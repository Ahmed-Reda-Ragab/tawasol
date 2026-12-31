# Tawasol — Product Development Roadmap
## Hybrid SaaS Platform | Product & Engineering Execution Plan

**Product:** Tawasol (تواصل)  
**Website:** https://tawasol.el-programmer.com  
**Architecture:** Hybrid SaaS — Shared Core + Industry-specific Modules  
**Primary Market:** Egypt  
**Language:** Arabic-first (RTL) + English  
**Technology:** Existing Laravel Application

---

# 1. Product Vision

Tawasol is a Hybrid SaaS platform that enables professionals, freelancers, consultants, and small businesses to create professional websites without coding, receive customer inquiries, manage leads, schedule appointments, and convert potential customers into paying clients.

The product should not be treated as a simple Website Builder.

It should evolve into:

**A Professional Website + CRM + Booking + Business Management Platform.**

### Main Value Proposition

"Your professional website, customers, and business activities in one place."

Arabic:

"موقعك المهني، وعملاؤك، وإدارة شغلك في مكان واحد."

---

# 2. Product Strategy

Adopt a Hybrid SaaS Architecture.

Instead of building separate applications for each profession, maintain:

1. Shared Core Platform.
2. Industry-specific Modules.
3. Configurable Website Templates.
4. Integrations Layer.

Each user selects their profession during onboarding, and the system enables relevant modules and website configurations based on that profession.

## Target Industries

### Industry 1: Creative Professionals
- Graphic Designers.
- Photographers.
- Video Editors.
- UI/UX Designers.
- Content Creators.

### Industry 2: Technology Professionals
- Freelance Developers.
- Software Agencies.
- IT Consultants.
- Digital Marketing Agencies.

### Industry 3: Consultants & Coaches
- Business Consultants.
- Career Coaches.
- Trainers.
- Professional Advisors.

### Industry 4: Medical
- Doctors.
- Clinics.
- Medical Centers.

### Industry 5: Legal & Accounting
- Lawyers.
- Accounting Offices.
- Financial Consultants.

### Future Industries
- Beauty & Personal Care.
- Home Services.
- Tutors & Trainers.

---

# 3. Existing Core Platform

IMPORTANT:

Before implementing new features, inspect the existing Laravel project and document its current functionality.

Do not rebuild existing functionality.

Do not duplicate existing modules.

Do not change existing business rules without understanding their dependencies.

The existing product already includes the following capabilities:

## Website Builder
- Professional website creation.
- Profession-based starting points.
- Five website styles.
- Arabic and English support.
- RTL support.
- Colors and fonts customization.
- Section ordering.
- Multiple websites depending on subscription.

## CRM
- Customer inquiries management.
- Lead statuses.
- Customer notes.
- Follow-up reminders.
- Customer tracking.
- Unlimited inquiries across current plans.

## Booking
- Appointment requests.
- Service selection.
- Preferred date and time.
- Owner confirmation or alternative proposal.

## Directory
- Professional directory.
- Search by profession and governorate.
- Optional listing.
- Multi-professional quotation requests.

## Notifications
- Email notifications.
- Telegram notifications.

## Analytics
- Website visits.
- Weekly visits and inquiries summary.

## Subscription Management
- Free.
- Professional.
- Business.
- Subscription expiration.
- Downgrade behavior.
- Storage limits.
- Multiple websites limits.

All existing functionality must remain operational.

---

# 4. Shared Core Platform — New Features

These features should serve multiple industries.

## Module A: Smart Forms Builder

Priority: P0

Create a configurable form builder.

### Features
- Create multiple forms.
- Add custom fields.
- Text fields.
- Email fields.
- Phone fields.
- Number fields.
- Dropdowns.
- Radio buttons.
- Checkboxes.
- Date fields.
- File uploads.
- Required and optional fields.
- Conditional fields.
- Form submission management.

### Integration
Every submission should be linked to:
- Website.
- Form.
- Customer.
- Lead.
- Submission source.

### Business Rules
- Forms must support Arabic and English.
- Form configurations must be tenant-isolated.
- Apply validation on the server.
- Restrict uploaded file types and sizes.
- Prevent unauthorized access to uploaded files.

---

## Module B: Service Packages

Priority: P0

Allow professionals to create service packages.

### Features
- Service title.
- Description.
- Price.
- Currency.
- Included features.
- Delivery duration.
- Optional add-ons.
- Package images.
- Active/inactive status.
- Display ordering.

### Examples
Designer:
- Basic Logo.
- Professional Branding.
- Full Brand Identity.

Photographer:
- Personal Session.
- Wedding Photography.
- Product Photography.

Consultant:
- Single Consultation.
- Monthly Consultation.
- Business Package.

Packages should be reusable across website templates and lead forms.

---

## Module C: Smart Lead Management

Priority: P0

Enhance the existing CRM.

### Features
- Lead source tracking.
- Customer timeline.
- Follow-up reminders.
- Lead assignment.
- Lead priority.
- Lead tags.
- Lost reasons.
- Customer interaction history.
- Lead conversion tracking.

### Lead Sources
- Website.
- QR Code.
- Direct link.
- Directory.
- Manual entry.
- Referral.
- Campaign.

### Lead Pipeline

New → Contacted → Interested → Proposal Sent → Negotiation → Won / Lost

Do not break the existing lead statuses. Design a backward-compatible migration or mapping strategy.

---

## Module D: Automation Engine

Priority: P1

Create a simple rule-based automation engine.

### Initial Automation Rules

1. New lead received:
   - Send Telegram notification.
   - Send email notification.
   - Create CRM activity.

2. Follow-up overdue:
   - Notify the account owner.

3. Appointment confirmed:
   - Notify customer through supported channels.

4. Lead converted to Won:
   - Update conversion analytics.

5. New website inquiry:
   - Notify the owner.

### Technical Requirements
- Use Laravel Queues and Jobs.
- Use scheduled tasks for time-based rules.
- Implement retry handling.
- Prevent duplicate notifications.
- Log automation execution.
- Allow automation activation/deactivation.

Avoid building an overly complicated visual workflow engine in the first version.

---

## Module E: Lead Analytics

Priority: P1

Add actionable analytics.

### Metrics
- Total website visits.
- Unique visitors.
- Total leads.
- Leads by source.
- Leads by service.
- Lead conversion rate.
- Won leads.
- Lost leads.
- Pending follow-ups.
- Appointment requests.

### Dashboard
Provide:
- Daily metrics.
- Weekly metrics.
- Monthly metrics.
- Date filtering.
- Simple charts.
- Comparison with previous periods.

Analytics must use reliable event tracking and avoid counting duplicate events incorrectly.

---

## Module F: Team & Permissions

Priority: P2

Allow Business users to add team members.

### Roles
- Owner.
- Admin.
- Manager.
- Employee.
- Receptionist.

### Capabilities
- Invite users.
- Assign leads.
- Assign appointments.
- Restrict sensitive sections.
- Track user activities.
- Revoke access.

Implement permission checks on the backend, not only by hiding frontend elements.

---

## Module G: Client Portal

Priority: P2

Provide customers with a secure portal.

### Features
- View submitted requests.
- View request status.
- View appointments.
- View approved proposals.
- Upload required documents.
- Receive updates.

Keep client data isolated and accessible only through authorized accounts.

---

# 5. Industry-Specific Modules

## Industry 1: Creative Professionals

Priority: P0 — First Industry Focus

### Feature 1: Advanced Portfolio Gallery
- Multiple galleries.
- Categories.
- Project images.
- Project descriptions.
- Featured projects.
- Sorting and ordering.

### Feature 2: Client Brief Builder
Allow professionals to create custom project intake forms.

Example: Logo Design Request

Fields:
- Business name.
- Business type.
- Desired design style.
- Preferred colors.
- Reference images.
- Budget.
- Expected delivery date.
- Project description.

Every submission should automatically create a CRM lead.

### Feature 3: Project Case Studies
- Project title.
- Client industry.
- Problem.
- Solution.
- Tools used.
- Final result.
- Project gallery.

### Feature 4: Client Proofing
Allow clients to review and approve selected designs or photos.

- Private project links.
- Password protection.
- Image comments.
- Approve/reject.
- Selection status.

### Feature 5: Project Delivery
- Upload deliverables.
- Secure download links.
- Delivery status.
- Delivery history.

---

## Industry 2: Developers & Agencies

Priority: P1

### Features
- Project Showcase.
- Technology Stack Badges.
- GitHub Integration.
- Team Profiles.
- Project Case Studies.
- Downloadable CV.
- Service Estimator.
- Project Request Wizard.
- Maintenance Packages.

### Project Request Wizard

Step 1: Project Type
- Website.
- E-commerce.
- Mobile Application.
- API.
- Custom Software.

Step 2: Design Requirements
- Existing design.
- Need design.
- Not sure.

Step 3: Technical Requirements
- Preferred technologies.
- Third-party integrations.
- Hosting requirements.

Step 4: Budget.

Step 5: Expected Timeline.

Step 6: Project Description and Attachments.

Submission automatically creates a qualified CRM lead.

---

## Industry 3: Consultants & Coaches

Priority: P1

### Features
- Consultation Booking.
- Session Packages.
- Availability Calendar.
- Pre-Consultation Forms.
- Meeting Links.
- Client Notes.
- Follow-up Plans.
- Testimonials.
- Recurring Sessions.
- Digital Resources.

### Pre-Consultation Form

Collect:
- Client objective.
- Current situation.
- Main challenges.
- Expected outcome.
- Preferred consultation date.

Integrate submissions with CRM and appointment requests.

---

## Industry 4: Doctors & Clinics

Priority: P2

### Features
- Doctor Profiles.
- Clinic Locations.
- Working Hours.
- Appointment Types.
- Appointment Requests.
- Appointment Reminders.
- Multiple Doctors.
- Waiting Lists.
- Receptionist Access.
- Cancellation Management.

### Appointment Management

Support:
- Doctor.
- Branch.
- Appointment type.
- Available schedule.
- Request confirmation.
- Alternative appointment proposals.
- Cancellation.
- Rescheduling.

### Important Security Requirements

- Do not collect unnecessary medical information.
- Separate appointment data from medical records.
- Apply strict access controls.
- Protect sensitive information.
- Maintain audit logs.
- Review applicable Egyptian privacy and professional regulations before launch.

Tawasol should not become a medical records system.

---

## Industry 5: Lawyers & Accountants

Priority: P2

### Features
- Practice Areas.
- Consultation Requests.
- Client Intake Forms.
- Document Requests.
- Consultation Fees.
- Office Locations.
- Team Profiles.
- Client Follow-ups.
- Service Packages.
- Secure Client Portal.

### Client Intake

Collect initial service-related information.

Avoid unnecessary sensitive information.

Uploaded documents must use private storage and secure authorization.

Review professional advertising and confidentiality requirements before launching this module.

---

# 6. Additional Future Industries

Do not implement these modules in the first release.

## Beauty & Personal Care
- Service Menu.
- Booking Calendar.
- Staff Scheduling.
- Offers.
- Before/After Gallery.

## Home Services
- Service Areas.
- Service Request Form.
- Photo Upload.
- Visit Scheduling.
- Job Status Tracking.

## Tutors & Trainers
- Courses.
- Student Registration.
- Session Booking.
- Course Packages.
- Student Follow-up.

---

# 7. Integrations Roadmap

## Existing Integrations
- Telegram.
- Email.

## Future Integrations

### WhatsApp Business API
- Notifications.
- Appointment reminders.
- Customer communication.
- Approved message templates.

Use official supported APIs and account for messaging costs and consent requirements.

### Google Calendar
- Appointment synchronization.
- Availability management.
- Calendar events.

### Payment Providers
- Egyptian payment gateways.
- InstaPay/manual payment verification.
- Future automated payment processing.

### GitHub
- Developer portfolio integration.
- Public project information.

### Video Meetings
- Google Meet.
- Zoom.

---

# 8. AI Features — Future Phase

Priority: P3

Build AI features only after validating demand.

### AI Website Assistant
- Generate professional descriptions.
- Improve service descriptions.
- Suggest website content.
- Generate FAQs.

### AI CRM Assistant
- Summarize customer inquiries.
- Suggest responses.
- Extract lead requirements.
- Suggest next follow-up actions.

### AI Proposal Assistant
Generate draft quotations based on:
- Service.
- Customer requirements.
- Selected package.
- Estimated project scope.

All generated content must be editable and approved by the professional.

Do not send AI-generated messages or proposals automatically without explicit authorization.

---

# 9. Subscription & Monetization Strategy

Preserve the existing subscription system.

Current plans:
- Free.
- Professional.
- Business.

Existing launch pricing should not be changed automatically.

### Proposed Future Plan Differentiation

Free:
- One website.
- Basic CRM.
- Basic forms.
- Basic analytics.

Professional:
- Multiple websites.
- Advanced forms.
- Service packages.
- Advanced analytics.
- Lead tracking.
- Basic automation.

Business:
- More websites.
- Advanced automation.
- Team members.
- Advanced permissions.
- Client portal.
- Advanced CRM.

### Monetization Rules
- Check plan permissions on the backend.
- Enforce storage limits.
- Enforce website limits.
- Keep subscription downgrades backward-compatible.
- Never delete customer data because of a downgrade.
- Define feature entitlements centrally.

Do not introduce artificial lead limits without business justification.

---

# 10. Product Development Roadmap

## Phase 0 — Existing System Audit

Priority: Mandatory

Before coding:

1. Inspect the Laravel application.
2. Identify Laravel and PHP versions.
3. Review project architecture.
4. Inspect existing database schema.
5. Identify existing models and relationships.
6. Review authentication and authorization.
7. Review multi-tenancy implementation.
8. Review subscription and billing logic.
9. Review website builder architecture.
10. Review CRM and booking implementations.
11. Review existing tests.
12. Identify technical debt and security issues.

### Deliverables
- Existing Architecture Report.
- Existing Features Inventory.
- Database Relationship Overview.
- Identified Risks.
- Recommended Implementation Strategy.

Do not modify application code during the initial audit.

## Phase 1 — Core Improvements

Priority: P0

Implement:
1. Smart Forms Builder.
2. Service Packages.
3. Smart Lead Management.
4. Creative Industry improvements.
5. Industry-based website templates.

## Phase 2 — Automation & Analytics

Priority: P1

Implement:
1. Automation Engine.
2. Follow-up automation.
3. Lead Source Tracking.
4. Advanced Analytics.
5. Conversion Tracking.

## Phase 3 — Industry Expansion

Priority: P2

Implement:
1. Developer & Agency Module.
2. Consultants & Coaches Module.
3. Medical Module.
4. Legal & Accounting Module.

## Phase 4 — Business Features

Priority: P2

Implement:
1. Team Management.
2. Permissions.
3. Client Portal.
4. Custom Domain support.

## Phase 5 — Integrations & AI

Priority: P3

Implement:
1. WhatsApp Business API.
2. Google Calendar.
3. Payment Gateway Integrations.
4. AI Website Assistant.
5. AI CRM Assistant.
6. AI Proposal Assistant.

---

# 11. Technical Architecture Guidelines

Use the existing architecture whenever possible.

Do not introduce unnecessary architectural complexity.

### Backend
- Laravel.
- Service Layer where appropriate.
- Form Requests for validation.
- Policies and Gates for authorization.
- Events and Listeners where useful.
- Queues and Jobs for asynchronous tasks.
- Scheduled Tasks for reminders.
- API Resources for API responses.

### Database
- Follow existing naming conventions.
- Use foreign keys and indexes.
- Add appropriate composite indexes.
- Use database transactions for multi-step business operations.
- Implement reversible migrations.
- Preserve existing data.
- Enforce tenant isolation.

### Frontend
- Follow existing frontend stack.
- Reuse existing components.
- Maintain RTL and LTR compatibility.
- Support responsive layouts.
- Maintain consistent design system.

### Storage
- Use private storage for confidential files.
- Use public storage only for intentionally public assets.
- Validate uploads.
- Implement secure file access.

### Notifications
- Queue email and Telegram notifications.
- Implement retry handling.
- Prevent duplicate messages.
- Track notification status.

### Observability
- Application logs.
- Error monitoring.
- Queue monitoring.
- Failed job monitoring.
- Important business events.

---

# 12. Multi-Tenancy & Security

This is a critical requirement.

Every new feature must respect the existing tenant isolation strategy.

Requirements:

1. A user must never access another tenant's data.
2. Websites must belong to authorized owners.
3. Leads must be scoped correctly.
4. Forms must be tenant-scoped.
5. File access must be authorized.
6. Team permissions must be enforced server-side.
7. Client portal access must be protected.
8. Sensitive actions must be logged.
9. Prevent IDOR vulnerabilities.
10. Protect public forms against spam and abuse.

Do not assume that hiding a record in the frontend is sufficient security.

---

# 13. Testing Requirements

Every feature must include appropriate tests.

### Required Tests
- Unit tests.
- Feature tests.
- Authorization tests.
- Tenant isolation tests.
- Validation tests.
- Subscription entitlement tests.
- File upload tests.
- Notification tests.
- Regression tests.

### Critical Scenarios

1. Tenant A cannot access Tenant B's leads.
2. Free users cannot access paid-only features.
3. Subscription downgrade does not delete existing data.
4. Invalid file uploads are rejected.
5. Unauthorized users cannot access private files.
6. Duplicate automation events do not create duplicate notifications.
7. Existing websites continue to work after migrations.
8. Existing CRM and booking functionality remain operational.

---

# 14. AI Agent Execution Instructions

You are working as a Senior Laravel Engineer and Software Architect on the existing Tawasol SaaS platform.

Your job is to improve the existing product incrementally.

## Mandatory Rules

1. Never rebuild the project from scratch.
2. Never assume an existing feature is missing without inspecting the code.
3. Never duplicate existing functionality.
4. Never change existing business rules without documenting the impact.
5. Never perform destructive database migrations.
6. Never remove existing user data.
7. Never hardcode subscription limits across multiple files.
8. Never bypass tenant isolation.
9. Never implement all roadmap features in one execution.
10. Never add dependencies without explaining why they are needed.

## Development Workflow

For every feature:

### Step 1 — Inspect
- Review relevant files.
- Review models.
- Review migrations.
- Review controllers.
- Review services.
- Review routes.
- Review frontend components.
- Review existing tests.

### Step 2 — Analyze
Document:
- Existing implementation.
- Missing functionality.
- Dependencies.
- Database changes.
- Security considerations.
- Subscription implications.

### Step 3 — Propose
Before coding, provide:
- Implementation plan.
- Files to create.
- Files to modify.
- Database changes.
- Expected behavior.
- Testing strategy.

### Step 4 — Implement
- Follow existing conventions.
- Keep changes focused.
- Reuse existing components.
- Maintain backward compatibility.
- Write tests.

### Step 5 — Validate
Run relevant tests.

Check:
- Functional correctness.
- Tenant isolation.
- Authorization.
- Subscription permissions.
- RTL/LTR behavior.
- Existing functionality.

### Step 6 — Report

After each feature, provide:

- What was implemented.
- Files changed.
- Database migrations.
- Tests executed.
- Test results.
- Known limitations.
- Manual testing instructions.
- Recommended next step.

Do not claim tests passed unless they were actually executed.

---

# 15. First Execution Task

Start with Phase 0: Existing System Audit.

Do not start implementing new features yet.

Analyze the current repository and produce:

1. `docs/product/current-system-audit.md`
2. `docs/product/feature-gap-analysis.md`
3. `docs/product/technical-roadmap.md`
4. `docs/product/implementation-backlog.md`

The implementation backlog should contain:
- Feature name.
- Priority.
- Business value.
- Technical complexity.
- Dependencies.
- Acceptance criteria.

Then recommend the first three features to implement based on:

- Existing architecture.
- Customer value.
- Development effort.
- Business impact.
- Time to market.

Wait for approval before starting Phase 1.

---

# 16. Business Success Criteria

The purpose of this roadmap is not to maximize the number of features.

The goal is to build a commercially successful SaaS product.

Initial validation targets:

- 30 potential customer conversations.
- 10 active product trials.
- 7 published websites.
- 5 paying customers.

Track:
- Activation Rate.
- Time to First Published Website.
- Lead Conversion Rate.
- Free-to-Paid Conversion.
- Monthly Recurring Revenue.
- Customer Churn.
- Feature Adoption.

Prioritize features that help users:
1. Create their website.
2. Receive real customer inquiries.
3. Follow up with potential customers.
4. Convert inquiries into paying customers.

---

# Final Instruction

Treat Tawasol as an existing commercial SaaS product, not a greenfield coding exercise.

Preserve its identity, existing users, existing data, and current functionality.

Build the shared platform first, then add industry-specific experiences incrementally.

**Business value comes before technical complexity.**

**Customer validation comes before unnecessary feature development.**

**Production reliability comes before adding more features.**
