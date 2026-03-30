# Streamlined BNB - Technical & Operations Blueprint

## Executive Summary

Streamlined BNB is an all-in-one property management system designed to minimize manual effort for short-term rental property owners. This document outlines the technical architecture and operational workflows for four core modules.

---

## Tech Stack Recommendation

### Backend
- **Framework**: Node.js with Express or NestJS (TypeScript)
- **API Style**: RESTful + GraphQL for complex queries
- **Queue System**: BullMQ (Redis) for async tasks
- **Authentication**: JWT + OAuth2

### Frontend
- **Web**: React.js with Next.js (SSR)
- **Mobile**: React Native (cross-platform)
- **State Management**: TanStack Query + Zustand
- **UI Framework**: Tailwind CSS + shadcn/ui

### Database
- **Primary**: PostgreSQL (relational data, bookings, users)
- **Caching**: Redis (sessions, rate limiting, real-time availability)
- **Search**: Elasticsearch or Meilisearch (property search)
- **File Storage**: AWS S3 or Cloudflare R2 (photos, documents)

### Third-Party Integrations
- **Channel Manager**:beds24, PriceLabs, Wheelhouse
- **Payment Processing**: Stripe Connect
- **SMS/Notifications**: Twilio, SendGrid
- **AI/Chatbot**: OpenAI API, LangChain

---

## Module 1: Central Booking Engine

### Database Schema

```sql
-- Properties
CREATE TABLE properties (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    owner_id UUID REFERENCES users(id),
    name VARCHAR(255) NOT NULL,
    address TEXT NOT NULL,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    property_type ENUM('apartment', 'house', 'condo', 'room', 'villa'),
    max_guests INT NOT NULL,
    bedrooms INT NOT NULL,
    beds INT NOT NULL,
    bathrooms DECIMAL(3,1) NOT NULL,
    amenities JSONB DEFAULT '[]',
    check_in_time TIME NOT NULL,
    check_out_time TIME NOT NULL,
    timezone VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Rooms (for multi-room properties)
CREATE TABLE rooms (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    name VARCHAR(255) NOT NULL,
    max_guests INT NOT NULL,
    bed_configuration JSONB,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Pricing Rules
CREATE TABLE pricing_rules (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    name VARCHAR(255),
    base_rate DECIMAL(10,2) NOT NULL,
    weekend_rate DECIMAL(10,2),
    weekly_discount DECIMAL(5,2),
    monthly_discount DECIMAL(5,2),
    cleaning_fee DECIMAL(10,2),
    extra_guest_fee DECIMAL(10,2),
    currency VARCHAR(3) DEFAULT 'USD',
    min_stay INT DEFAULT 1,
    max_stay INT DEFAULT 365,
    start_date DATE,
    end_date DATE,
    days_of_week INT[], -- 0=Sunday, 6=Saturday
    is_active BOOLEAN DEFAULT true,
    priority INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Dynamic Pricing Rules (AI-driven)
CREATE TABLE dynamic_pricing (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    enabled BOOLEAN DEFAULT false,
    min_price DECIMAL(10,2),
    max_price DECIMAL(10,2),
    competitor_weight DECIMAL(3,2) DEFAULT 0.3,
    demand_weight DECIMAL(3,2) DEFAULT 0.4,
    calendar_weight DECIMAL(3,2) DEFAULT 0.3,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Bookings
CREATE TABLE bookings (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    room_id UUID REFERENCES rooms(id),
    guest_id UUID REFERENCES guests(id),
    channel_id UUID REFERENCES channels(id), -- Airbnb, Booking.com, etc.
    external_id VARCHAR(255), -- External booking ID
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    guests_adults INT DEFAULT 1,
    guests_children INT DEFAULT 0,
    guests_infants INT DEFAULT 0,
    nightly_rate DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    cleaning_fee DECIMAL(10,2),
    service_fee DECIMAL(10,2),
    taxes DECIMAL(10,2),
    total DECIMAL(10,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'USD',
    status ENUM('pending', 'confirmed', 'cancelled', 'checked_in', 'checked_out', 'no_show') DEFAULT 'pending',
    payment_status ENUM('pending', 'partial', 'paid', 'refunded', 'failed') DEFAULT 'pending',
    cancellation_policy VARCHAR(50),
    special_requests TEXT,
    source ENUM('direct', 'airbnb', 'booking', 'vrbo', 'expedia') DEFAULT 'direct',
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    CONSTRAINT valid_date_range CHECK (check_out > check_in),
    CONSTRAINT valid_guests CHECK (guests_adults >= 0 AND guests_children >= 0 AND guests_infants >= 0)
);

-- Availability Cache (real-time)
CREATE TABLE availability_cache (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    date DATE NOT NULL,
    available_rooms INT NOT NULL,
    min_price DECIMAL(10,2),
    max_price DECIMAL(10,2),
    booked_count INT DEFAULT 0,
    updated_at TIMESTAMP DEFAULT NOW(),
    UNIQUE(property_id, date)
);

-- Channels (OTA integrations)
CREATE TABLE channels (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(100) NOT NULL,
    type ENUM('airbnb', 'booking', 'vrbo', 'expedia', 'direct', 'custom'),
    api_credentials JSONB,
    is_active BOOLEAN DEFAULT true,
    commission_rate DECIMAL(5,2),
    created_at TIMESTAMP DEFAULT NOW()
);

-- Blocked Dates (owner blocks)
CREATE TABLE blocked_dates (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    reason VARCHAR(255),
    created_at TIMESTAMP DEFAULT NOW()
);
```

### Double-Booking Prevention

```sql
-- Transaction-safe booking creation with locking
CREATE OR REPLACE FUNCTION create_booking_safe(
    p_property_id UUID,
    p_check_in DATE,
    p_check_out DATE,
    p_guest_id UUID
) RETURNS UUID AS $$
DECLARE
    v_booking_id UUID;
    v_conflict_exists BOOLEAN;
BEGIN
    -- Check for conflicts with row-level lock
    SELECT EXISTS (
        SELECT 1 FROM bookings b
        WHERE b.property_id = p_property_id
        AND b.status NOT IN ('cancelled', 'no_show')
        AND b.check_in < p_check_out
        AND b.check_out > p_check_in
        FOR UPDATE SKIP LOCKED
    ) INTO v_conflict_exists;
    
    IF v_conflict_exists THEN
        RAISE EXCEPTION 'Dates not available';
    END IF;
    
    -- Create booking
    INSERT INTO bookings (property_id, check_in, check_out, guest_id)
    VALUES (p_property_id, p_check_in, p_check_out, p_guest_id)
    RETURNING id INTO v_booking_id;
    
    -- Update availability cache
    PERFORM update_availability_cache(p_property_id, p_check_in, p_check_out);
    
    RETURN v_booking_id;
END;
$$ LANGUAGE plpgsql;
```

### Channel Manager Integration

```typescript
// Channel sync service
interface ChannelAdapter {
    pushAvailability(property: Property, dates: DateRange[]): Promise<void>;
    pullBookings(property: Property): Promise<ExternalBooking[]>;
    cancelBooking(booking: Booking, reason: string): Promise<void>;
    updatePricing(property: Property, nightlyRate: number): Promise<void>;
}

class AirbnbAdapter implements ChannelAdapter {
    async pushAvailability(property: Property, dates: DateRange[]): Promise<void> {
        const payload = dates.map(d => ({
            start_date: d.start,
            end_date: d.end,
            availability: 'available'
        }));
        await this.api.post(`/listings/${property.external_id}/calendar/bulk`, { entries: payload });
    }
    
    async pullBookings(property: Property): Promise<ExternalBooking[]> {
        const reservations = await this.api.get(`/reservations`, {
            params: { listing_id: property.external_id, _limit: 100 }
        });
        return reservations.map(this.mapToInternal);
    }
}
```

---

## Module 2: Automated Guest Portal

### Guest Journey Workflow

```
Guest Booking Confirmed
        │
        ▼
┌───────────────────┐
│  Trigger Webhook │
│  (Booking Created)│
└─────────┬─────────┘
          │
          ▼
┌───────────────────┐
│  Send Welcome     │
│  Email + SMS      │
└─────────┬─────────┘
          │
          ▼
┌───────────────────┐
│  24hrs Before    │
│  Check-in         │
└─────────┬─────────┘
          │
          ▼
┌───────────────────┐
│  Auto Check-in    │
│  Instructions     │
│  + House Manual   │
│  + Smart Lock Code │
└─────────┬─────────┘
          │
          ▼
┌───────────────────┐
│  During Stay      │
│  - AI FAQ Bot     │
│  - Request Mgmt  │
│  - Local Recs     │
└─────────┬─────────┘
          │
          ▼
┌───────────────────┐
│  Check-out       │
│  - Auto Checkout │
│  - Review Request│
│  - Late Checkout │
└───────────────────┘
```

### Database Schema

```sql
-- Guests
CREATE TABLE guests (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    email VARCHAR(255) NOT NULL UNIQUE,
    phone VARCHAR(20),
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    full_name VARCHAR(200),
    date_of_birth DATE,
    country VARCHAR(2),
    language VARCHAR(10) DEFAULT 'en',
    marketing_consent BOOLEAN DEFAULT false,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Guest Portal Access
CREATE TABLE guest_portal_sessions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    booking_id UUID REFERENCES bookings(id) ON DELETE CASCADE,
    guest_id UUID REFERENCES guests(id),
    access_token VARCHAR(255) NOT NULL UNIQUE,
    expires_at TIMESTAMP NOT NULL,
    ip_address INET,
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Digital House Manuals
CREATE TABLE house_manuals (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    title VARCHAR(255) NOT NULL,
    content JSONB NOT NULL,
    sections JSONB DEFAULT '[]',
    images JSONB DEFAULT '[]',
    videos JSONB DEFAULT '[]',
    language VARCHAR(10) DEFAULT 'en',
    is_template BOOLEAN DEFAULT false,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Check-in Instructions (auto-generated)
CREATE TABLE checkin_instructions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    check_in_type ENUM('keypad', 'lockbox', 'meet_guest', 'smart_lock', 'concierge') NOT NULL,
    instructions TEXT,
    smart_lock_code VARCHAR(10),
    lockbox_code VARCHAR(10),
    gate_code VARCHAR(20),
    wifi_network VARCHAR(100),
    wifi_password VARCHAR(100),
    parking_info TEXT,
    checkin_time_start TIME,
    checkin_time_end TIME,
    late_checkin_available BOOLEAN DEFAULT false,
    contact_phone VARCHAR(20),
    emergency_contact VARCHAR(255),
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- FAQ Categories
CREATE TABLE faq_categories (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    name VARCHAR(100) NOT NULL,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Property-specific FAQs
CREATE TABLE faqs (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    category_id UUID REFERENCES faq_categories(id),
    question VARCHAR(500) NOT NULL,
    answer TEXT NOT NULL,
    keywords JSONB DEFAULT '[]',
    is_ai_enhanced BOOLEAN DEFAULT false,
    view_count INT DEFAULT 0,
    helpful_count INT DEFAULT 0,
    sort_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- AI Chatbot Conversations
CREATE TABLE chatbot_conversations (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    booking_id UUID REFERENCES bookings(id),
    guest_id UUID REFERENCES guests(id),
    started_at TIMESTAMP DEFAULT NOW(),
    ended_at TIMESTAMP,
   满意度 rating INT,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Chatbot Messages
CREATE TABLE chatbot_messages (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    conversation_id UUID REFERENCES chatbot_conversations(id) ON DELETE CASCADE,
    role ENUM('user', 'assistant', 'system') NOT NULL,
    content TEXT NOT NULL,
    intent VARCHAR(100),
    confidence DECIMAL(5,4),
    created_at TIMESTAMP DEFAULT NOW()
);

-- Guest Requests
CREATE TABLE guest_requests (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    booking_id UUID REFERENCES bookings(id) ON DELETE CASCADE,
    type ENUM('cleaning', 'maintenance', 'late_checkout', 'extra_towels', 'early_checkin', 'question', 'other') NOT NULL,
    priority ENUM('low', 'medium', 'high', 'emergency') DEFAULT 'medium',
    description TEXT NOT NULL,
    status ENUM('pending', 'in_progress', 'resolved', 'cancelled') DEFAULT 'pending',
    assigned_to UUID REFERENCES staff(id),
    photos JSONB DEFAULT '[]',
    resolved_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);
```

### AI FAQ Bot Architecture

```typescript
// OpenAI-powered FAQ system
interface FAQBotConfig {
    propertyId: string;
    houseManualId: string;
    knowledgeBase: FAQ[];
    maxTokens: number;
    temperature: number;
}

class FAQBot {
    private openai: OpenAI;
    private vectorStore: Pinecone;
    
    async answerQuestion(guestId: string, question: string): Promise<BotResponse> {
        // 1. Get guest context
        const guest = await this.guestService.getGuest(guestId);
        
        // 2. Semantic search in FAQ knowledge base
        const relevantFAQs = await this.searchRelevantFAQs(question, guest.booking.propertyId);
        
        // 3. Build context from house manual
        const houseManual = await this.houseManualService.getByProperty(guest.booking.propertyId);
        
        // 4. Generate response
        const completion = await this.openai.chat.completions.create({
            model: 'gpt-4-turbo-preview',
            messages: [
                {
                    role: 'system',
                    content: this.buildSystemPrompt(houseManual, relevantFAQs)
                },
                {
                    role: 'user',
                    content: question
                }
            ],
            temperature: 0.7,
            max_tokens: 500
        });
        
        // 5. Log conversation
        await this.logConversation(guest.bookingId, question, completion.choices[0].message.content);
        
        // 6. Escalate if confidence is low
        if (completion.choices[0].finish_reason === 'length') {
            await this.escalateToHuman(guest.bookingId, question);
        }
        
        return {
            answer: completion.choices[0].message.content,
            sources: relevantFAQs.map(f => ({ id: f.id, question: f.question }))
        };
    }
    
    private buildSystemPrompt(manual: HouseManual, faqs: FAQ[]): string {
        return `
You are a helpful virtual concierge for a vacation rental property.
Answer guest questions based ONLY on the information provided below.

HOUSE MANUAL:
${JSON.stringify(manual.content)}

RELEVANT FAQs:
${faqs.map(f => `Q: ${f.question}\nA: ${f.answer}`).join('\n\n')}

Guidelines:
- Be friendly, concise, and helpful
- Only answer based on provided information
- If you don't know, say so honestly
- For emergencies, direct them to call the emergency contact
- Always offer additional help at the end
        `;
    }
}
```

---

## Module 3: Operations & Maintenance Hub

### Database Schema

```sql
-- Staff Members
CREATE TABLE staff (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES users(id),
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    role ENUM('cleaner', 'maintenance', 'manager', 'owner') NOT NULL,
    hourly_rate DECIMAL(10,2),
    certifications JSONB DEFAULT '[]',
    skills JSONB DEFAULT '[]',
    availability JSONB DEFAULT '{}',
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Cleaning Tasks
CREATE TABLE cleaning_tasks (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    booking_id UUID REFERENCES bookings(id),
    assigned_to UUID REFERENCES staff(id),
    type ENUM('checkout', 'turnover', 'deep_clean', 'routine', 'inspection') NOT NULL,
    status ENUM('pending', 'assigned', 'in_progress', 'photo_pending', 'verified', 'completed', 'failed') DEFAULT 'pending',
    scheduled_date DATE NOT NULL,
    scheduled_time TIME,
    started_at TIMESTAMP,
    completed_at TIMESTAMP,
    notes TEXT,
    photos JSONB DEFAULT '[]',
    verified_by UUID REFERENCES staff(id),
    verified_at TIMESTAMP,
    cleaning_type ENUM('standard', 'deep', 'move_in', 'move_out') DEFAULT 'standard',
    estimated_duration INT, -- minutes
    actual_duration INT, -- minutes
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Task Checklist Templates
CREATE TABLE cleaning_checklists (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    name VARCHAR(255) NOT NULL,
    items JSONB NOT NULL,
    estimated_minutes INT,
    is_default BOOLEAN DEFAULT false,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Photo Verification
CREATE TABLE task_photos (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    task_id UUID REFERENCES cleaning_tasks(id) ON DELETE CASCADE,
    category VARCHAR(100) NOT NULL,
    url VARCHAR(500) NOT NULL,
    thumbnail_url VARCHAR(500),
    s3_key VARCHAR(255) NOT NULL,
    taken_at TIMESTAMP DEFAULT NOW(),
    lat DECIMAL(10, 8),
    lng DECIMAL(11, 8),
    verified BOOLEAN DEFAULT false,
    verified_by UUID REFERENCES staff(id),
    verified_at TIMESTAMP,
    rejection_reason TEXT,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Maintenance Requests
CREATE TABLE maintenance_requests (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    booking_id UUID REFERENCES bookings(id),
    reported_by UUID REFERENCES guests(id),
    category ENUM('plumbing', 'electrical', 'hvac', 'appliance', 'furniture', 'structural', 'pest', 'other') NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    priority ENUM('low', 'medium', 'high', 'emergency') DEFAULT 'medium',
    status ENUM('reported', 'assigned', 'in_progress', 'parts_ordered', 'completed', 'cancelled') DEFAULT 'reported',
    assigned_to UUID REFERENCES staff(id),
    photos JSONB DEFAULT '[]',
    estimated_cost DECIMAL(10,2),
    actual_cost DECIMAL(10,2),
    scheduled_date DATE,
    completed_at TIMESTAMP,
    vendor_id UUID REFERENCES vendors(id),
    invoice_url VARCHAR(500),
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Vendors/Contractors
CREATE TABLE vendors (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(255) NOT NULL,
    company_name VARCHAR(255),
    email VARCHAR(255),
    phone VARCHAR(20) NOT NULL,
    category VARCHAR(100) NOT NULL,
    service_areas JSONB DEFAULT '[]',
    hourly_rate DECIMAL(10,2),
    flat_rate JSONB DEFAULT '{}',
    license_number VARCHAR(100),
    insurance_expiry DATE,
    rating DECIMAL(3,2),
    is_verified BOOLEAN DEFAULT false,
    notes TEXT,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Staff Schedules
CREATE TABLE staff_schedules (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    staff_id UUID REFERENCES staff(id) ON DELETE CASCADE,
    property_id UUID REFERENCES properties(id),
    day_of_week INT NOT NULL, -- 0-6
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT NOW()
);
```

### Automated SMS Notification Workflow

```typescript
// Checkout trigger service
class CheckoutTriggerService {
    private twilio: Twilio;
    private taskQueue: Queue;
    
    async handleCheckout(booking: Booking): Promise<void> {
        // 1. Calculate cleaning window
        const nextCheckin = await this.bookingService.getNextCheckin(booking.propertyId);
        const cleaningWindow = this.calculateCleaningWindow(booking.checkOut, nextCheckin?.checkIn);
        
        // 2. Create cleaning task
        const task = await this.cleaningTaskService.create({
            propertyId: booking.propertyId,
            bookingId: booking.id,
            type: 'checkout',
            scheduledDate: booking.checkOut,
            scheduledTime: this.getOptimalTime(cleaningWindow),
            cleaningType: this.determineCleaningType(booking)
        });
        
        // 3. Find and assign available cleaner
        const cleaner = await this.staffService.findAvailableCleaner(
            booking.propertyId,
            task.scheduledDate,
            task.scheduledTime
        );
        
        if (cleaner) {
            await this.cleaningTaskService.assign(task.id, cleaner.id);
        }
        
        // 4. Send SMS notification
        await this.sendCleaningNotification(cleaner, task, booking);
        
        // 5. Schedule follow-up if not completed
        await this.scheduleFollowUp(task);
    }
    
    private async sendCleaningNotification(
        cleaner: Staff,
        task: CleaningTask,
        booking: Booking
    ): Promise<void> {
        const message = `
🧹 New Cleaning Assignment

Property: ${booking.property.name}
Address: ${booking.property.address}
Date: ${task.scheduledDate}
Time: ${task.scheduledTime || 'Flexible'}
Check-out: ${booking.guest?.fullName || 'Guest'}

Instructions:
- Remove all trash
- Change bed linens
- Deep clean bathroom & kitchen
- Vacuum all floors
- Restock amenities

📸 Take photos when complete for verification.

Link: ${this.config.portalUrl}/tasks/${task.id}
        `.trim();
        
        await this.twilio.messages.create({
            body: message,
            from: this.config.twilioNumber,
            to: cleaner.phone
        });
        
        // Send push notification via Expo/FCM
        await this.pushNotificationService.send(cleaner.userId, {
            title: 'New Cleaning Assignment',
            body: `${booking.property.name} - ${task.scheduledDate}`,
            data: { taskId: task.id }
        });
    }
}
```

### Photo Verification System

```typescript
// Photo verification workflow
class PhotoVerificationService {
    private awsRekognition: Rekognition;
    private photoRequirements = {
        bedroom: ['bed_made', 'no_dirt_on_floor', 'towels_placed'],
        bathroom: ['sink_clean', 'toilet_clean', 'mirror_clean', 'floor_dry'],
        kitchen: ['counter_clean', 'sink_empty', 'appliances_clean', 'floor_clean'],
        living: ['tidy_appearance', 'no_dirt_on_floor', 'pillows_arranged']
    };
    
    async verifyPhotos(taskId: string): Promise<VerificationResult> {
        const task = await this.cleaningTaskService.get(taskId);
        const photos = await this.photoService.getByTask(taskId);
        
        const results = [];
        
        for (const photo of photos) {
            const room = photo.category;
            const requirements = this.photoRequirements[room] || [];
            
            const analysis = await this.awsRekognition.detectLabels({
                Image: { S3Object: { Bucket: this.bucket, Name: photo.s3Key } }
            });
            
            const detectedLabels = analysis.Labels.map(l => l.Name.toLowerCase());
            
            const passed = requirements.every(req => 
                detectedLabels.some(label => label.includes(req.replace('_', ' ')))
            );
            
            results.push({
                photoId: photo.id,
                category: room,
                detectedLabels,
                passed,
                suggestions: requirements.filter(r => 
                    !detectedLabels.some(l => l.includes(r.replace('_', ' ')))
                )
            });
        }
        
        const allPassed = results.every(r => r.passed);
        
        await this.cleaningTaskService.updateStatus(taskId, allPassed ? 'verified' : 'failed');
        
        if (!allPassed) {
            // Notify cleaner of failures
            await this.notificationService.sendToCleaner(task.assignedTo, {
                title: 'Photo Verification Failed',
                body: `Some photos for ${task.property.name} need improvement`,
                details: results.filter(r => !r.passed)
            });
        }
        
        return { results, allPassed };
    }
}
```

---

## Module 4: Financial Intelligence Dashboard

### Database Schema

```sql
-- Financial Transactions
CREATE TABLE transactions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    booking_id UUID REFERENCES bookings(id),
    cleaning_task_id UUID REFERENCES cleaning_tasks(id),
    maintenance_id UUID REFERENCES maintenance_requests(id),
    type ENUM('booking', 'cleaning', 'maintenance', 'refund', 'payout', 'expense', 'adjustment') NOT NULL,
    category VARCHAR(100) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'USD',
    status ENUM('pending', 'completed', 'failed', 'cancelled') DEFAULT 'pending',
    payment_method VARCHAR(50),
    description TEXT,
    receipt_url VARCHAR(500),
    external_id VARCHAR(255),
    transaction_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Revenue Analytics (aggregated daily)
CREATE TABLE daily_revenue (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    date DATE NOT NULL,
    bookings_count INT DEFAULT 0,
    total_revenue DECIMAL(12,2) DEFAULT 0,
    room_revenue DECIMAL(12,2) DEFAULT 0,
    cleaning_fees DECIMAL(10,2) DEFAULT 0,
    service_fees DECIMAL(10,2) DEFAULT 0,
    taxes_collected DECIMAL(10,2) DEFAULT 0,
    discounts_given DECIMAL(10,2) DEFAULT 0,
    channel_fees DECIMAL(10,2) DEFAULT 0,
    net_revenue DECIMAL(12,2) DEFAULT 0,
    available_nights INT DEFAULT 0,
    booked_nights INT DEFAULT 0,
    occupancy_rate DECIMAL(5,4),
    adr DECIMAL(10,2),
    revpar DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT NOW(),
    UNIQUE(property_id, date)
);

-- Cleaning Costs Tracking
CREATE TABLE cleaning_costs (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    task_id UUID REFERENCES cleaning_tasks(id),
    cleaner_id UUID REFERENCES staff(id),
    date DATE NOT NULL,
    base_cost DECIMAL(10,2) NOT NULL,
    supplies_cost DECIMAL(10,2) DEFAULT 0,
    travel_cost DECIMAL(10,2) DEFAULT 0,
    overtime_cost DECIMAL(10,2) DEFAULT 0,
    total_cost DECIMAL(10,2) NOT NULL,
    payment_status ENUM('pending', 'paid', 'disputed') DEFAULT 'pending',
    paid_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Seasonal Pricing Rules
CREATE TABLE seasonal_pricing (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    name VARCHAR(255) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    multiplier DECIMAL(4,2) DEFAULT 1.0,
    min_stay INT,
    day_type ENUM('weekday', 'weekend', 'all'),
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Demand Analytics Cache
CREATE TABLE demand_analytics (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    date DATE NOT NULL,
    local_events JSONB DEFAULT '[]',
    competitor_occupancy DECIMAL(5,4),
    search_volume_index DECIMAL(10,2),
    demand_score INT, -- 1-100
    recommended_rate DECIMAL(10,2),
    confidence DECIMAL(3,2),
    source VARCHAR(50),
    created_at TIMESTAMP DEFAULT NOW(),
    UNIQUE(property_id, date)
);

-- Payout Records
CREATE TABLE payouts (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    property_id UUID REFERENCES properties(id) ON DELETE CASCADE,
    owner_id UUID REFERENCES users(id),
    amount DECIMAL(12,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'USD',
    status ENUM('pending', 'processing', 'completed', 'failed') DEFAULT 'pending',
    method ENUM('bank_transfer', 'paypal', 'stripe', 'check') NOT NULL,
    reference VARCHAR(255),
    processed_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT NOW()
);
```

### Revenue Metrics Calculation

```typescript
// Analytics service
class RevenueAnalyticsService {
    async calculateRevPAR(propertyId: string, startDate: Date, endDate: Date): Promise<RevPARMetrics> {
        const dailyData = await this.dailyRevenueRepo.find({
            propertyId,
            date: { $gte: startDate, $lte: endDate }
        });
        
        const totalRevenue = dailyData.reduce((sum, d) => sum + d.netRevenue, 0);
        const totalNights = dailyData.reduce((sum, d) => sum + d.availableNights, 0);
        const bookedNights = dailyData.reduce((sum, d) => sum + d.bookedNights, 0);
        
        const revpar = totalNights > 0 ? totalRevenue / totalNights : 0;
        const occupancy = totalNights > 0 ? bookedNights / totalNights : 0;
        const adr = bookedNights > 0 ? totalRevenue / bookedNights : 0;
        
        return {
            period: { startDate, endDate },
            totalRevenue,
            totalNights,
            bookedNights,
            revpar,
            occupancyRate: occupancy * 100,
            adr,
            breakdown: dailyData
        };
    }
    
    async getOccupancyTrends(propertyId: string, months: number = 12): Promise<OccupancyTrend[]> {
        const startDate = new Date();
        startDate.setMonth(startDate.getMonth() - months);
        
        const data = await this.dailyRevenueRepo.aggregate([
            { $match: { propertyId, date: { $gte: startDate } } },
            {
                $group: {
                    _id: { $month: '$date' },
                    avgOccupancy: { $avg: '$occupancyRate' },
                    avgRevPAR: { $avg: '$revpar' },
                    totalRevenue: { $sum: '$netRevenue' },
                    bookingCount: { $sum: '$bookingsCount' }
                }
            },
            { $sort: { '_id': 1 } }
        ]);
        
        return data.map(d => ({
            month: d._id,
            occupancyRate: d.avgOccupancy * 100,
            revPAR: d.avgRevPAR,
            revenue: d.totalRevenue,
            bookings: d.bookingCount
        }));
    }
}
```

### AI-Driven Pricing Recommendations

```typescript
// Dynamic pricing service
class DynamicPricingService {
    private openai: OpenAI;
    
    async generateRecommendations(propertyId: string): Promise<PricingRecommendation[]> {
        const property = await this.propertyService.get(propertyId);
        const demandData = await this.demandService.getUpcoming(propertyId, 90);
        const competitorData = await this.competitorService.getNearby(property);
        const historicalPerformance = await this.analyticsService.getPerformance(propertyId, 365);
        
        const completion = await this.openai.chat.completions.create({
            model: 'gpt-4-turbo-preview',
            messages: [
                {
                    role: 'system',
                    content: `You are a revenue management expert for vacation rentals. 
Analyze the data and provide pricing recommendations for the next 90 days.
Consider: demand trends, local events, competitor pricing, seasonality, and historical performance.
Output a JSON array with: date, recommended_rate, confidence, and reasoning.`
                },
                {
                    role: 'user',
                    content: JSON.stringify({
                        property,
                        demandData,
                        competitorData,
                        historicalPerformance
                    })
                }
            ],
            temperature: 0.3,
            response_format: { type: 'json_object' }
        });
        
        const recommendations = JSON.parse(completion.choices[0].message.content);
        
        // Save recommendations
        await this.saveRecommendations(propertyId, recommendations);
        
        return recommendations;
    }
    
    async applyRecommendedPricing(propertyId: string): Promise<void> {
        const recommendations = await this.pricingRepo.getPending(propertyId);
        
        for (const rec of recommendations) {
            if (rec.confidence >= 0.8) {
                await this.pricingRuleService.create({
                    propertyId,
                    startDate: rec.date,
                    endDate: rec.date,
                    baseRate: rec.recommendedRate,
                    isDynamic: true,
                    source: 'ai_recommendation'
                });
            }
        }
    }
}
```

---

## API Architecture

### API Gateway / Communication Flow

```
┌─────────────────────────────────────────────────────────────────────┐
│                          API GATEWAY                                │
│                     (Next.js API Routes)                            │
└──────────────────────────────┬──────────────────────────────────────┘
                               │
        ┌──────────────────────┼──────────────────────┐
        │                      │                      │
        ▼                      ▼                      ▼
┌───────────────┐    ┌───────────────┐    ┌───────────────┐
│   BOOKING     │    │   GUEST       │    │  OPERATIONS   │
│   SERVICE     │    │   PORTAL      │    │    SERVICE    │
│   (NestJS)    │    │   SERVICE     │    │   (NestJS)    │
└───────┬───────┘    └───────┬───────┘    └───────┬───────┘
        │                    │                    │
        └────────────────────┼────────────────────┘
                             │
                    ┌────────▼────────┐
                    │   PostgreSQL    │
                    │   (Primary DB)  │
                    └────────┬────────┘
                             │
        ┌─────────────────────┼─────────────────────┐
        │                    │                     │
        ▼                    ▼                     ▼
┌───────────────┐    ┌───────────────┐    ┌───────────────┐
│     Redis     │    │  Elasticsearch │    │     S3/R2    │
│   (Cache/     │    │   (Search)    │    │   (Files)    │
│    Queue)     │    │               │    │               │
└───────────────┘    └───────────────┘    └───────────────┘
```

### WebSocket Events

```typescript
// Real-time updates
interface WebSocketEvents {
    // Booking events
    'booking:created': (booking: Booking) => void;
    'booking:updated': (booking: Booking) => void;
    'booking:cancelled': (booking: Booking) => void;
    
    // Task events
    'task:assigned': (task: CleaningTask) => void;
    'task:status_changed': (task: CleaningTask) => void;
    'task:photo_uploaded': (photo: TaskPhoto) => void;
    
    // Guest events
    'guest:checkin': (booking: Booking) => void;
    'guest:checkout': (booking: Booking) => void;
    'guest:request': (request: GuestRequest) => void;
    
    // Financial events
    'payout:completed': (payout: Payout) => void;
}
```

### Key API Endpoints

```typescript
// Booking Engine API
router.post('/api/bookings', bookingController.create);
router.get('/api/availability', availabilityController.search);
router.post('/api/bookings/:id/confirm', bookingController.confirm);
router.post('/api/bookings/:id/cancel', bookingController.cancel);
router.get('/api/properties/:id/pricing', pricingController.calculate);

// Guest Portal API
router.get('/api/portal/:token/checkin', portalController.getCheckinInstructions);
router.post('/api/portal/:token/requests', portalController.createRequest);
router.get('/api/portal/:token/faqs', faqController.search);
router.post('/api/portal/chat', chatbotController.chat);

// Operations API
router.get('/api/tasks', taskController.list);
router.post('/api/tasks', taskController.create);
router.put('/api/tasks/:id/status', taskController.updateStatus);
router.post('/api/tasks/:id/photos', photoController.upload);
router.get('/api/maintenance', maintenanceController.list);

// Financial API
router.get('/api/analytics/revpar', analyticsController.getRevPAR);
router.get('/api/analytics/occupancy', analyticsController.getOccupancy);
router.get('/api/transactions', transactionController.list);
router.post('/api/payouts', payoutController.create);
router.get('/api/pricing/recommendations', pricingController.getRecommendations);
```

---

## Deployment Architecture

```
┌─────────────────────────────────────────────────────────────────────┐
│                        CDN (Cloudflare)                            │
│                    Static Assets, DDoS Protection                  │
└──────────────────────────────┬──────────────────────────────────────┘
                               │
┌──────────────────────────────▼──────────────────────────────────────┐
│                    Next.js Frontend (Vercel/AWS)                    │
│                    - SSR/ISR Pages                                  │
│                    - API Routes                                     │
└──────────────────────────────┬──────────────────────────────────────┘
                               │
┌──────────────────────────────▼──────────────────────────────────────┐
│                    API Load Balancer (AWS ALB)                     │
└──────────────────────────────┬──────────────────────────────────────┘
                               │
        ┌──────────────────────┼──────────────────────┐
        │                      │                      │
        ▼                      ▼                      ▼
┌───────────────┐    ┌───────────────┐    ┌───────────────┐
│  NestJS       │    │  NestJS       │    │   Worker      │
│  (Booking)    │    │  (Operations) │    │   (Background)│
│   :3001       │    │   :3002       │    │    :3003      │
└───────────────┘    └───────────────┘    └───────────────┘
        │                      │                      │
        └──────────────────────┼──────────────────────┘
                                │
                    ┌───────────▼───────────┐
                    │    Redis Cluster      │
                    │  (Cache + Queue)       │
                    └───────────┬───────────┘
                                │
                    ┌───────────▼───────────┐
                    │   PostgreSQL Cluster  │
                    │   (Primary + Replica) │
                    └───────────────────────┘
```

---

## Summary

This blueprint provides a comprehensive foundation for Streamlined BNB:

| Module | Key Features | Tech Highlights |
|--------|--------------|------------------|
| **Booking Engine** | Real-time availability, double-booking prevention, channel sync | Row-level locking, Redis caching, webhook integrations |
| **Guest Portal** | Zero-touch check-in, digital manual, AI FAQ bot | OpenAI integration, JWT tokens, push notifications |
| **Operations Hub** | Auto task assignment, SMS notifications, photo verification | Twilio, AWS Rekognition, geolocation validation |
| **Financial Dashboard** | RevPAR tracking, cleaning costs, AI pricing | Daily aggregations, ML recommendations, Stripe Connect |

The architecture is designed for horizontal scaling, real-time updates, and seamless third-party integrations while maintaining data consistency and security.
