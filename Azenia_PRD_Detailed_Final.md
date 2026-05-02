Azenia Seating &amp; Event Platform

Product Requirements Document (PRD) - MVP Final

Document Type: Engineering and QA Build Specification

Purpose: Dense, implementation-ready business requirements, user stories, and acceptance criteria for the Azenia Seating &amp; Event Platform MVP.

Notes: This document captures the final decisions made in requirements discovery, including organizer workflow, attendee purchase workflow, payments, orders, seating, and check-in behavior.

---

Implementation status key (project checklist):

- ✅ DONE: implemented in codebase
- 🟨 PARTIAL: partially implemented / some edge cases remain
- ⬜ TODO: not implemented yet

This PRD has been annotated with these status tags as work is completed.

1. System Overview

1.1 Business Requirements

The Azenia Seating &amp; Event Platform shall provide a unified software platform for event organizers to create, configure, publish, sell, manage, and operate events that include both ticketing and seating. The platform shall combine event website creation, ticketing, reserved seating, attendee data collection, order management, payment collection, and day-of-event check-in in one system. ✅ DONE

The MVP shall focus on a single event lifecycle from organizer setup through attendee purchase and check-in. The platform shall be built mobile-friendly and optimized for future scale, including future support for multi-event organizations and white labeling, which are future enhancements and not part of the MVP core build. ✅ DONE

The core product differentiator shall be the organizer-facing venue designer and real-time reserved seating engine. That designer shall provide functionally equivalent capability to the previously created Azenia seating software hosted at seatingplansoftware.pages.dev, including venue layout creation, sectioning, seat mapping, and ticket-to-seat assignment. 🟨 PARTIAL (seat planner exists; full parity not fully audited)

1.2 Product Goals

Enable organizers to create public event pages and configure ticketed experiences without technical setup. ✅ DONE

Support both general admission and reserved seating ticket types within the same event and the same order. ✅ DONE

Provide real-time seat availability, temporary seat locking, and concurrency-safe purchase logic. ✅ DONE

Support payment collection via Stripe for cards and support offline payment collection via cash and check. 🟨 PARTIAL (Stripe + offline exist; full Stripe edge cases not audited)

Provide organizer tools for orders, payment follow-up, attendee lookup, and event-day check-in. ✅ DONE

Provide one QR code per order that can be re-used until all ticket quantities on the order have been checked in. ✅ DONE

1.3 User Stories

As an organizer, I want one system to configure and operate my ticketed event so that I can publish an event page, sell tickets, manage attendees, and check people in without using multiple platforms.

As an attendee, I want a clean registration flow so that I can select tickets, select seats if required, pay, and receive my event confirmation.

As a platform owner, I want the system structured clearly so engineering and QA can implement and validate the intended behavior.

1.4 Acceptance Criteria

The platform supports event creation, event website configuration, ticket setup, seating layout design, attendee checkout, payment processing, orders management, and QR-based check-in. ✅ DONE

All organizer-facing features are accessible from a persistent event dashboard. ✅ DONE

The attendee-facing experience is accessible from an event subdomain URL generated during event creation. ⬜ TODO (current public URLs are slug/path-based)

2. User Roles and Access Model

2.1 Business Requirements

The platform shall support three primary role categories in MVP: Platform Admin, Event Organizer, and Attendee. Platform Admin is a platform-level role. Event Organizer is the primary business user of the product and may later expand to multiple invited team members for the same event. Attendee is the public end user who interacts with the event page and purchase flow. 🟨 PARTIAL (roles exist; fine-grained restrictions are limited)

The MVP shall support invited team members at the event level for operational functions. Invited team members shall be permitted to access orders, attendee lookup, and check-in workflows. Future role-based restrictions for billing, refunds, and settings may be introduced later; however, the product intent shall note that owner/admin-only restrictions may be applied once formal roles are introduced. 🟨 PARTIAL (team members exist; some restrictions are not modeled)

2.1.1 Platform Admin

Can view all users in the platform. ✅ DONE

Can see how many events each user has created. ✅ DONE

Can see whether a user is on free version, subscription, or other payment model once billing is introduced. ⬜ TODO (billing model not implemented)

Can see whether payments are current if subscription billing is introduced later. ⬜ TODO (billing model not implemented)

Can access a user&#039;s profile and drill into the user&#039;s events. ✅ DONE

Can see tickets, ticket types, floor plans, discount codes, prices, and effectively everything the organizer can do for support and administration purposes. 🟨 PARTIAL (core inspection exists; not every organizer screen is mirrored in admin)

2.1.2 Event Organizer

Can create and manage events. ✅ DONE

Can configure the public event website and content. 🟨 PARTIAL (website builder exists; some modules content is UI-only/todo)

Can create and edit ticket types, discount codes, seating maps, orders, and attendees. ✅ DONE

Can preview and publish the event site. ✅ DONE

Can collect online and offline payments and manage order lifecycle. ✅ DONE

2.1.3 Attendee

Can view public event information on the event URL. ✅ DONE

Can register for tickets and seats based on availability and ticket rules. ✅ DONE

Can complete checkout and receive ticket details and QR code by email. ✅ DONE

2.2 User Stories

As a platform admin, I want to inspect any user&#039;s setup and event data so that I can support operations and troubleshoot issues.

As an organizer, I want to manage my event end-to-end so that I can configure what attendees see and how tickets are sold.

As an attendee, I want to purchase tickets and receive confirmation so that I can attend the event.

2.3 Acceptance Criteria

Platform Admin can access all users and all event records. ✅ DONE

Organizer can access only their event and invited event team experiences in MVP. ✅ DONE

Attendee has no access to organizer dashboard functionality. ✅ DONE

3. Authentication and Entry Points

3.1 Business Requirements

The system shall support secure organizer and admin authentication via email and password. The system shall support session persistence across refresh and a forgot-password/reset-password capability. Public event pages shall not require login for browsing or purchasing. Attendees may optionally sign in if the experience later supports attendee accounts, but attendee account creation is not required to purchase in MVP unless specifically configured later. ✅ DONE (attendee accounts not required)

The platform shall support two distinct entry points: (a) organizer/admin authentication to the dashboard, and (b) attendee access to public event subdomain pages. 🟨 PARTIAL (public entry exists, but not true subdomain)

3.2 User Stories

As a user, I want to log in securely so I can access my event dashboard.

As an attendee, I want to access the event page without needing organizer credentials.

3.3 Acceptance Criteria

Valid credentials allow access to the correct dashboard experience. ✅ DONE

Invalid credentials return an error state and do not allow access. ✅ DONE

Sessions persist during standard browsing and refresh. ✅ DONE

Public event pages are accessible without organizer login. ✅ DONE

4. Organizer Event Dashboard Landing

4.1 Business Requirements

Upon organizer login, the system shall display an event listing dashboard. This screen shall show all events created by the organizer. The default view shall display active or upcoming events sorted chronologically. The dashboard shall also provide a way to view historical or past events. If the organizer has not created any events, the screen shall display an empty state with a create-event call to action. ✅ DONE

This screen should visually resemble the organizer dashboard references provided by the user, where the organizer can immediately understand whether events exist and whether they should create a new event. 🟨 PARTIAL (functionally complete; exact visual match may differ)

4.2 User Stories

As an organizer, I want to see all of my events in one place so I can quickly continue working on an existing event or create a new one.

As an organizer with no events yet, I want a clear prompt to create my first event.

4.3 Acceptance Criteria

The dashboard defaults to active/upcoming events. ✅ DONE

Events are ordered chronologically. ✅ DONE

Past events are accessible through a separate view or tab. ✅ DONE

A Create Event Now action is visible when no events exist and may also remain visible generally. ✅ DONE

5. Event Creation Wizard ✅ DONE

5.1 Business Requirements

The event creation flow shall use a multi-step wizard. The intent of this wizard is to quickly scaffold an event and its feature set before the organizer lands on the event dashboard. The screens shall follow the flow demonstrated in the supplied screenshots. ✅ DONE

5.1.1 Step 1 - Select Event Elements

The organizer shall be able to select one or more event elements, such as Registration, Fundraising, Expo, Sessions, Networking, and Main Stage Sessions or similar modules. These selections are not decorative. They shall drive downstream module enablement in the event dashboard, public website tabs, and data model availability. ✅ DONE

Registration enables ticketing, checkout, and attendee/order flows. ✅ DONE

Fundraising enables fundraising tools. 🟨 PARTIAL (core pages exist; full fundraising tools scope not fully audited)

Expo enables exhibitor-oriented content and navigation tab visibility. 🟨 PARTIAL (navigation/tab gating exists; exhibitor data module not implemented)

Sessions/Main Stage/Agenda-related modules enable agenda/session-related areas. ✅ DONE

Networking enables networking-related content areas. 🟨 PARTIAL (Meetings pages exist; networking features are UI-only)

5.1.2 Step 2 - Conditional Fundraising Tool Selection

If the organizer selected Fundraising in the prior step, the system shall present an additional screen asking which fundraising tools are needed. Options include Donation Page, Auction, Fund a Need, Raffle, Text to Give, and Select All. The selections shall persist to the event configuration and may enable future modules and public tabs. 🟨 PARTIAL (fundraising tool selection persists; not all tools implemented)

5.1.3 Step 3 - Event Details

The organizer shall enter the base event details: event name, event URL slug/subdomain, start date and time, end date and time, timezone, and location. The event URL shall be auto-generated and based on the product domain using subdomain format, not path format. 🟨 PARTIAL (slug + uniqueness enforced; true subdomain URL not implemented)

Event URL format shall be subdomain-based, for example event-name.azeniaseating.com or equivalent domain branding when finalized. ⬜ TODO

Slug shall be globally unique within the platform domain. ✅ DONE

Slug shall be lowercase and hyphen-separated; no spaces. ✅ DONE

The event record shall be created at this step and the URL reserved immediately. 🟨 PARTIAL (event is created; subdomain reservation not implemented)

5.1.4 Event Creation Output

Once the wizard is completed, the system shall create the event and direct the organizer to the event overview dashboard. The event URL must already exist at this point and should be available for preview even if the event is not yet published. 🟨 PARTIAL (preview exists; URL is path-based)

5.2 User Stories

As an organizer, I want to pick the features my event needs so that the dashboard only exposes relevant modules. ✅ DONE

As an organizer, I want the event URL created for me so that I do not have to manually create a public event page. ✅ DONE

As an organizer, I want to land on a dashboard immediately after creation so that I can continue configuring the event. ✅ DONE

5.3 Acceptance Criteria

Selected modules persist after event creation. ✅ DONE

Conditional fundraising tool screen only appears when Fundraising is selected. ✅ DONE

The event cannot be created without required details. ✅ DONE

A unique event subdomain is reserved during creation. ⬜ TODO

Organizer is redirected to the new event dashboard after successful creation. ✅ DONE

6. Event Overview Dashboard

6.1 Business Requirements

After creation, each event shall have an overview dashboard. This dashboard is the organizer&#039;s home base for managing the event. It shall display the event summary, publish button, preview event site button, quick setup shortcuts, registration metrics, and status of event features. 🟨 PARTIAL (dashboard exists; some metrics/panels may be incomplete)

The organizer must be able to preview the attendee-facing event site at any time, regardless of how complete the event configuration is. The goal of the dashboard is to provide a clear management cockpit for configuring and publishing the public event registration site. ✅ DONE

6.1.1 Dashboard Summary Elements

Event name and image/logo. ✅ DONE

Date and time summary. ✅ DONE

Event format. ✅ DONE

Organizer summary. 🟨 PARTIAL

Publish action. ✅ DONE

Preview Event Site action. ✅ DONE

Quick actions such as Create Tickets, Customize Landing Page, Add Session, Add Speakers, Add Team Members. 🟨 PARTIAL (core shortcuts exist; depends on modules)

Registration summary including ticket count, tickets sold, attendees, add-ons, and agenda status where available. 🟨 PARTIAL

Feature availability/status panel. 🟨 PARTIAL

6.1.2 Preview and Publish Rules

Preview must work even if the event is incomplete. ✅ DONE

Preview routes to the event URL in draft/preview mode or draft-content rendering mode. ✅ DONE

Publish makes the event publicly accessible based on publishing validation rules. ✅ DONE

Preview and Publish are distinct actions. ✅ DONE

6.2 User Stories

As an organizer, I want a dashboard summary so that I know what parts of the event are configured and what still needs setup. ✅ DONE

As an organizer, I want to preview the attendee-facing site at any time so I can see exactly what the attendee experience looks like. ✅ DONE

6.3 Acceptance Criteria

Overview shows event-level summary information and setup shortcuts. ✅ DONE

Preview button is available even before publish. ✅ DONE

Publish action is blocked if publish validation fails. ✅ DONE

Overview reflects registration and attendee data as orders are created. 🟨 PARTIAL


Reference screenshot: Event overview dashboard

7. Event Dashboard Navigation Structure ✅ DONE

7.1 Business Requirements

Each event dashboard shall use a persistent left navigation structure. This navigation shall expose major modules and submodules used to configure the event and operate it once sales begin. The navigation structure shall be visually similar to the screenshots provided by the user. ✅ DONE

Overview ✅ DONE

Analytics 🟨 PARTIAL (UI-only / gated)

Event Details ✅ DONE

Event Design ✅ DONE

Registration ✅ DONE

Attendees ✅ DONE

Event Content 🟨 PARTIAL

Text to Give ⬜ TODO

Sponsors 🟨 PARTIAL (UI-only / gated)

Meetings 🟨 PARTIAL (UI-only / gated)

Engage 🟨 PARTIAL (UI-only)

Settings 🟨 PARTIAL

Certain modules may be enabled or disabled based on the event elements selected during event creation. In MVP, the navigation may still display major categories, but feature dependency logic shall drive whether underlying functionality is active. ✅ DONE

7.2 User Stories

As an organizer, I want a persistent left navigation so I can quickly move between event setup areas. ✅ DONE

As an organizer, I want related sub-pages grouped together so I can understand where to configure tickets, attendees, and event content. ✅ DONE

7.3 Acceptance Criteria

Navigation is persistent inside an event. ✅ DONE

Active section is visually highlighted. ✅ DONE

Sub-pages are grouped under major modules such as Registration and Attendees. ✅ DONE


Reference screenshot: Event dashboard left navigation

8. Event Details Module

8.1 Business Requirements

The Event Details page shall expose the foundational event configuration fields and enabled features for an existing event. This page shall include editable fields for event name, organizer, start and end dates/times, event format, event type if used, location, and feature cards/toggles. It shall also include event logo and pre-event access timing where applicable based on the references supplied. 🟨 PARTIAL

8.1.1 Required Editable Fields

Event Name ✅ DONE

Organizer 🟨 PARTIAL

Event Starts date and time ✅ DONE

Event Ends date and time ✅ DONE

Timezone ✅ DONE

Event Format ✅ DONE

Event Type if applicable 🟨 PARTIAL

Location ✅ DONE

Event Logo image 🟨 PARTIAL

8.1.2 Feature Card Configuration

The Event Details page shall reflect which event modules are active for this event. The organizer shall be able to visually see enabled modules, such as Main Stage Sessions, Sessions and Workshops, Networking, Expo, and similar cards. These cards represent event experience areas and must stay synchronized with the original feature choices and later event configuration. 🟨 PARTIAL

8.1.3 Additional Event Flags

Allow attendees to access the event app or event hub after the event ends, if applicable. ⬜ TODO

Private Event toggle, which makes the event URL unlisted and unsearchable if supported. 🟨 PARTIAL

Pre-event access start timing where relevant. 🟨 PARTIAL

8.2 User Stories

As an organizer, I want to edit event metadata after creation so that I can refine details without recreating the event. ✅ DONE

As an organizer, I want to see which event modules are active so that I know what attendee-facing components are expected to appear. ✅ DONE

8.3 Acceptance Criteria

Organizer can edit event name, timing, location, and branding from Event Details. 🟨 PARTIAL

Feature cards reflect configured modules. ✅ DONE

Changes save correctly and propagate to public event pages where relevant. 🟨 PARTIAL


Reference screenshot: Event Details page


Reference screenshot: Expanded Event Details layout

9. Event Design Module and Public Website Builder 🟨 PARTIAL

9.1 Business Requirements

Event Design is a crucial module. This module shall control the attendee-facing landing page and the content that appears on the public event site before a user begins registration. The organizer must be able to edit the About tab content using rich text editing controls, upload or change header images and event images, configure visible website tabs, and preview how the landing page will look once published. 🟨 PARTIAL

9.1.1 Event Website Builder

Supports a basic website builder experience with a live preview area. 🟨 PARTIAL

Allows selecting or applying a base theme/template. 🟨 PARTIAL

Allows configuration of visible navigation tabs, including About, Agenda, Sponsors, Speakers, Exhibitors, Donate, and Venue Map. ✅ DONE

Allows rich text editing of the About/Description content including text formatting, links, images, videos, or embeds if supported later. 🟨 PARTIAL

Allows editing of event hero/header image and event card image. 🟨 PARTIAL

Shows a preview of the event registration card, event details, and content sections as the organizer edits them. 🟨 PARTIAL

9.1.2 Data Synchronization

The website builder must stay synchronized with data entered elsewhere in the event dashboard. For example, when the organizer later creates speakers, sponsors, sessions, or venue map content in their respective modules, those website tabs should reflect that data when the organizer returns to Event Design or previews the public event site. 🟨 PARTIAL

About tab content comes from Event Design rich text content. 🟨 PARTIAL

Agenda tab content comes from sessions or agenda modules. ✅ DONE

Sponsors tab content comes from sponsor data. ⬜ TODO (UI-only module gated; data module not implemented)

Speakers tab content comes from speaker data. ✅ DONE

Exhibitors tab content comes from expo/exhibitor data if enabled. ⬜ TODO

Venue Map may eventually connect to venue or seating output where appropriate. 🟨 PARTIAL

9.1.3 Public Contact Display

The public event site shall show organizer name and support email. Phone number is optional. The site shall not require direct personal phone numbers. ✅ DONE

9.1.4 Public Registration States

The event public page shall behave according to the final registration state rules below. 🟨 PARTIAL

| State | Behavior |
| --- | --- |
| Unpublished | Event page is not publicly accessible. Organizer preview remains accessible. ✅ DONE |
| Published - Registration Opens Later | Public page is accessible. Register button is disabled. Message displays registration open date and time. 🟨 PARTIAL |
| Published - Registration Open | Public page is accessible. Register button is enabled if at least one public ticket type is purchasable. ✅ DONE |
| Published - Sold Out | Register button is disabled when no purchasable public ticket types are currently available for sale. ✅ DONE |
| Published - Registration Closed | Register button is disabled. Message indicates registration is closed. 🟨 PARTIAL |
| Published - Event Ended | Register button is disabled. Message indicates the event has ended. 🟨 PARTIAL |

The public page shall show a price range rather than only the lowest ticket price. 🟨 PARTIAL

9.2 User Stories

As an organizer, I want to visually design the event landing page so that attendees see a polished registration experience. 🟨 PARTIAL

As an organizer, I want other configured event modules to automatically appear on the public site so that I do not have to enter duplicate content. 🟨 PARTIAL

As an attendee, I want to understand the event details, schedule, and related content before I register. ✅ DONE

9.3 Acceptance Criteria

Organizer can edit About content with rich text controls. 🟨 PARTIAL

Organizer can change event images and website appearance settings available in MVP. 🟨 PARTIAL

The public page reflects synchronized content from other modules. 🟨 PARTIAL

Register button state follows registration availability rules. 🟨 PARTIAL

Organizer contact details display on the public page. ✅ DONE


Reference screenshot: Event Design website builder ✅ DONE (reference)


Reference screenshot: Public event page preview ✅ DONE (reference)


Reference screenshot: Public event page ✅ DONE (reference)

10. Event Design Sub-Tab: Setup Tickets and Venue Designer

10.1 Business Requirements

Under Event Design, there shall be a Setup Tickets sub-tab or equivalent area where the organizer can access the event venue designer. This designer is a core requirement and must deliver the same functionality as the organizer-facing seating software previously created and hosted at https://seatingplansoftware.pages.dev/. 🟨 PARTIAL

10.1.1 Designer Functional Parity Requirements

Create and edit seating layouts for event venues. ✅ DONE

Create sections, rows, and seats. ✅ DONE

Support common venue objects such as seats, tables, or grouped seating structures if already present in the source designer. 🟨 PARTIAL

Allow drag-and-drop placement. ✅ DONE

Allow zoom and pan over the design canvas. ✅ DONE

Allow alignment, selection, movement, and section mapping behaviors functionally equivalent to the prior product. 🟨 PARTIAL

Allow assigning seats or sections to specific ticket types. ✅ DONE

Allow saving draft layout changes. ✅ DONE

Require explicit save and publish behavior before public seat inventory is updated, especially once tickets are on sale. ✅ DONE

10.1.2 Venue-to-Ticket Mapping

The venue designer is the system of record for reserved seat inventory. The organizer shall use the venue designer to assign seats and/or sections to ticket types. The attendee-facing seat legend and seat availability behavior shall pull from the venue designer state. ✅ DONE

10.1.3 Draft and Publish Behavior for Layout Changes

Changes in the venue designer remain in draft until saved/published by the organizer. ✅ DONE

If tickets are already on sale or seats are already sold, the system must warn the organizer before destructive seating changes. 🟨 PARTIAL

Existing sold seat assignments must not be broken by layout changes. 🟨 PARTIAL

10.2 User Stories

As an organizer, I want a venue designer inside the event setup so that I can build the seating chart for attendees to use during registration. ✅ DONE

As an organizer, I want seats assigned to ticket types so that attendees only see seats they are allowed to purchase. ✅ DONE

10.3 Acceptance Criteria

Organizer can open the venue designer from event setup. ✅ DONE

Layout changes can be saved in draft and later published. ✅ DONE

Seat-to-ticket mappings from the venue designer drive attendee seat selection behavior. ✅ DONE

11. Registration Module: Ticket Types

11.1 Business Requirements

The Registration module shall contain a ticket setup experience that closely mirrors the screenshot references. The organizer shall be able to create ticket types, control quantity, set prices, define availability windows, define fees, and open a side panel or side drawer to create/edit ticket settings. The user explicitly requested an exact functional replica of this behavior. 🟨 PARTIAL

11.1.1 Ticket Type Core Fields

Ticket name ✅ DONE

Ticket description if applicable ✅ DONE

Ticket type price ✅ DONE

Total quantity available ✅ DONE

Sales start date and time ✅ DONE

Sales end date and time ✅ DONE

Visibility status such as public, hidden, or invite-only if supported in MVP or staged for later ✅ DONE

Minimum purchase quantity if supported ✅ DONE

Maximum purchase quantity if supported ✅ DONE

11.1.2 Seat Selection Toggle

When creating or editing a ticket type, the organizer must explicitly enable or disable seat selection. This is a required field because the attendee flow differs depending on whether the ticket requires seat assignment. ✅ DONE

If Enable Seat Selection is on, the ticket type requires seat selection during attendee checkout. ✅ DONE

If Enable Seat Selection is off, the ticket behaves as general admission quantity-based inventory. ✅ DONE

Reserved-seat ticket types cannot be made live unless they are mapped to active seat inventory in the venue designer. ✅ DONE

11.1.3 Ticket Pricing Rules

Seats cannot have different prices within the same ticket type in MVP. ✅ DONE

Pricing is controlled at the ticket-type level only. ✅ DONE

If a ticket type is seat-enabled, every seat mapped to that ticket type uses the same ticket price. ✅ DONE

Seat-level price overrides are not supported in MVP. ✅ DONE

11.1.4 Mixed Event Support

A single event may include both general admission ticket types and reserved seating ticket types. The same attendee order may contain multiple ticket types in one transaction. ✅ DONE

11.1.5 Ticket Fees

Organizer-defined fees shall be configured per order in percentage terms. Organizer shall be able to choose whether fees are absorbed by the organizer or passed through to the buyer. This fee behavior must flow through to order summary and checkout. ✅ DONE

11.1.6 Ticket Availability and Public Visibility

Unpublished tickets or future-sale tickets shall not appear publicly until their configured start date/time. ✅ DONE

When no purchasable public ticket types are available for sale, the public Register button shall be disabled. ✅ DONE

If the event is sold out, Register shall be disabled. ✅ DONE

11.2 User Stories

As an organizer, I want to create different ticket types so I can sell both GA and reserved seating products. ✅ DONE

As an organizer, I want a seat-selection toggle on tickets so that reserved seating behaves differently from GA. ✅ DONE

As an attendee, I want ticket availability and pricing to display correctly so I understand what I can purchase. ✅ DONE

11.3 Acceptance Criteria

Organizer can create and edit ticket types from the Registration module. ✅ DONE

Ticket type settings include seat-selection behavior. ✅ DONE

Reserved-seat tickets cannot publish without active seat mapping. ✅ DONE

Multiple ticket types can be purchased within a single order. ✅ DONE

12. Registration Module: Discount Codes and Access Codes ✅ DONE

12.1 Business Requirements

The Registration module shall include a Discount and Access Codes page. Organizers shall be able to create codes that apply either a percentage discount or a fixed amount discount. Codes may apply to specific ticket types or to the entire order. ✅ DONE

12.1.1 Discount Configuration

Code value/name ✅ DONE

Discount type: percent or fixed amount ✅ DONE

Application scope: specific ticket types or whole order ✅ DONE

Applicable ticket types if ticket-specific ✅ DONE

Validity dates if included in MVP or prepared for later enhancement ✅ DONE

Usage constraints if included later 🟨 PARTIAL (max uses supported; advanced constraints are limited)

12.1.2 Discount Behavior in Mixed Orders

If a discount code is configured for the whole order, all eligible order lines may be discounted. ✅ DONE

If a discount code is configured for specific ticket types, only those ticket line items shall be discounted. ✅ DONE

Discounts shall not be applied to ineligible line items in the same mixed-ticket order. ✅ DONE

12.2 User Stories

As an organizer, I want to create influencer codes or partner discounts so that I can promote sales strategically. ✅ DONE

As an attendee, I want to enter a discount code during purchase so that the discount is applied accurately. ✅ DONE

12.3 Acceptance Criteria

Organizer can create percent or fixed discounts. ✅ DONE

Discounts can apply to ticket-specific or whole-order scope. ✅ DONE

Order totals update correctly when a valid discount is applied. ✅ DONE

13. Attendee-Facing Purchase Flow Overview

13.1 Business Requirements

The attendee purchase flow shall begin at the public event URL. The attendee shall click Register Now and enter a structured checkout flow. The final step naming adopted by the product is: ✅ DONE

Tickets &amp; Seats ✅ DONE

Attendee Details ✅ DONE

Checkout ✅ DONE

Internally, the system may include supporting sub-steps, but the attendee-visible step labels should remain consistent with the chosen option above. The attendee experience must support events containing both general admission and reserved seating ticket types. ✅ DONE

13.2 User Stories

As an attendee, I want a clear multi-step checkout flow so I know where I am in the registration process. ✅ DONE

As an attendee, I want the event summary visible during checkout so I remain confident that I am buying the correct event. ✅ DONE

13.3 Acceptance Criteria

Register button routes to the purchase flow. ✅ DONE

Visible purchase step labels follow the chosen naming convention. ✅ DONE

Order summary and event summary are visible during checkout. ✅ DONE


Reference screenshot: Tickets &amp; Seats step with mixed seat map and GA selection ✅ DONE (reference)

14. Purchase Step 1: Tickets &amp; Seats

14.1 Business Requirements

The Tickets &amp; Seats step shall combine reserved seating selection and general admission quantity selection in one screen when the event contains both kinds of ticket types. The attendee shall see the event seating layout on the page, sold/unavailable seats, selectable seats, and a right-side order summary that updates as selections are made. ✅ DONE

14.1.1 Screen Composition

Visible seating map in the upper main content area for seat-enabled ticket types. ✅ DONE

General admission ticket selectors on the same page where applicable. ✅ DONE

Event summary card on the right showing event image/name/date/time/location and support contact link. ✅ DONE

Order summary card on the right showing selected ticket lines, fees, subtotal, and total. ✅ DONE

Seat legend showing available, selected, sold/unavailable, and held/reserved states. The legend should pull from the venue designer seat state model. 🟨 PARTIAL

14.1.2 Reserved Seat Selection Logic

Attendee may only select seats that are mapped to the selected reserved seating ticket type. ✅ DONE

Already sold seats cannot be selected. ✅ DONE

Seats currently held by another user cannot be selected. ✅ DONE

Seat selection count must match quantity required for seat-enabled ticket lines. ✅ DONE

If attendee selects four reserved seats, attendee must pay for all four. Partial purchase of selected seats is not allowed. ✅ DONE

14.1.3 General Admission Selection Logic

For GA ticket types, attendee selects quantity rather than seats. ✅ DONE

GA inventory is quantity-based and does not require seat map interaction. ✅ DONE

GA and reserved ticket lines may coexist in one order. ✅ DONE

14.1.4 Live Order Summary Behavior

As seats are selected or GA quantities changed, the order summary updates in real time. ✅ DONE

Fees, subtotal, and total update immediately. ✅ DONE

The system should display remaining ticket counts where relevant. 🟨 PARTIAL

14.1.5 Mobile Behavior

Seat map must support pinch zoom and drag/pan on mobile. 🟨 PARTIAL

Order summary must remain readable on smaller screens. 🟨 PARTIAL

GA selectors and seat map interactions must remain usable on mobile without breaking layout. 🟨 PARTIAL

14.2 User Stories

As an attendee, I want to choose my reserved seat and GA tickets from one screen so that I can complete my purchase efficiently. ✅ DONE

As an attendee, I want immediate pricing feedback so I understand the financial impact of what I selected. ✅ DONE

14.3 Acceptance Criteria

Seat map displays reserved seating availability. ✅ DONE

GA selectors display for non-seat-enabled ticket types. ✅ DONE

Order summary updates live as selections change. ✅ DONE

Attendee cannot continue with invalid reserved seat quantity. ✅ DONE

15. Real-Time Seat Locking and Inventory Control

15.1 Business Requirements

The platform shall use a real-time seat locking model to prevent overselling and double-booking. Seats and order inventory must be concurrency-safe. The system must distinguish between online checkout holds and offline payment holds. ✅ DONE

15.1.1 Online Checkout Hold

Reserved seats selected during online checkout shall be held for 10 minutes. ✅ DONE

The hold must be enforced server-side, not only on the client. ✅ DONE

A visible countdown timer shall be shown during the attendee flow. ✅ DONE

Refreshing the browser must not allow the user to abuse or reset the timer without server-side validation. ✅ DONE

15.1.2 Hold Expiration Behavior

If the 10-minute hold expires before successful checkout, the attendee shall be shown a message that their reservation expired. ✅ DONE

Affected reserved seats shall be removed from the cart. ✅ DONE

GA tickets shall remain in the cart. ✅ DONE

Order summary shall recalculate automatically. ✅ DONE

User remains in the flow and must reselect seats before continuing. ✅ DONE

15.1.3 Offline Payment Hold

If payment type is cash or check, seats shall be held and shown as unavailable for 48 hours. ✅ DONE

After 48 hours, if still unpaid, the order status automatically changes to Expired and seats are released back into inventory. ✅ DONE

This same 48-hour unpaid expiration logic applies to manually created offline orders unless the organizer marks the order paid at the time of creation. ✅ DONE

15.1.4 Organizer Offline Hold Actions

Organizer/admin actions shall support extending the hold by X hours/days. ✅ DONE

Organizer/admin shall be able to manually keep seats blocked. ✅ DONE

Organizer/admin shall be able to resend payment reminders or payment follow-up communication where applicable. ✅ DONE

15.2 User Stories

As an attendee, I want seats temporarily reserved while I check out so they are not taken while I am paying. ✅ DONE

As an organizer, I want offline payment holds to keep seats unavailable while I wait for cash or check payment. ✅ DONE

As an organizer, I want administrative controls on pending offline orders so I can manage payment timing. ✅ DONE

15.3 Acceptance Criteria

Reserved seats are locked for 10 minutes during online checkout. ✅ DONE

Expired online holds release seats and preserve GA line items. ✅ DONE

Offline cash/check orders hold seats for 48 hours unless marked paid sooner. ✅ DONE

Pending offline orders can be administratively extended and followed up. ✅ DONE

16. Purchase Step 2: Attendee Details ✅ DONE

16.1 Business Requirements

After tickets/seats are selected, the attendee shall continue to an Attendee Details step. This screen shall collect person-level registration information and must support two delivery modes, as reflected by the screenshots: (a) send registration details to me via email, and (b) send registration details to my guests via email. ✅ DONE

16.1.1 Data Model Distinction

The system must distinguish between Buyer and Attendee. One buyer may purchase multiple tickets for one or more attendees. Buyer and attendee records may overlap if the buyer is also one of the attendees. ✅ DONE

16.1.2 Required Fields for Buyer

First Name - required ✅ DONE

Last Name - required ✅ DONE

Email - required ✅ DONE

Phone Number - input field required by requirement set ✅ DONE

Address - input field required by requirement set ✅ DONE

16.1.3 Required Fields for Attendee

First Name - required ✅ DONE

Last Name - required ✅ DONE

Email - required when the send-to-guests option is selected, and still collected as part of attendee details generally ✅ DONE

Phone Number - input field required ✅ DONE

Address - input field required ✅ DONE

16.1.4 Send-to-Me vs Send-to-Guests Behavior

If Send registration details to me via email is selected, the UI shall show a Buyer Details section and collect buyer information. ✅ DONE

If Send registration details to my guests via email is selected, the system shall show attendee forms for each ticket/registration line and require attendee email in addition to first and last name. ✅ DONE

Regardless of selection, both buyer and attendees receive ticket details and QR code emails in the final decision model. ✅ DONE

16.1.5 Screen Behavior

Attendee details forms shall expand based on the number and type of tickets in the order. ✅ DONE

The screen shall continue to show event summary and order summary on the right. ✅ DONE

The countdown timer for reserved seats shall remain visible if reserved seats are in the order. ✅ DONE

16.2 User Stories

As a buyer, I want to control whether I receive all registration details or my guests receive their own details so that the registration emails go to the correct people. ✅ DONE

As an organizer, I want standardized attendee data fields so that I can identify attendees  later in orders and check-in. ✅ DONE

16.3 Acceptance Criteria

Buyer details fields are required when the send-to-me option is selected. ✅ DONE

Attendee-specific email fields are required when the send-to-guests option is selected. ✅ DONE

Phone and address fields are present for buyer and attendee records. ✅ DONE

Number of attendee forms aligns with purchased registrations where relevant. ✅ DONE


Reference screenshot: Attendee Details step ✅ DONE (reference)


Reference screenshot: Buyer details field group ✅ DONE (reference)

17. Purchase Step 3: Checkout and Payment Processing

17.1 Business Requirements

After attendee details are completed, the attendee shall continue to Checkout. Checkout shall support Stripe card payments and may also support organizer-selected offline payment methods such as cash or check. Payment configuration is controlled by the organizer at the event level. ✅ DONE

17.1.1 Supported Payment Methods

Stripe for card payments. ✅ DONE

Cash. ✅ DONE

Check. ✅ DONE

17.1.2 Stripe Behavior

Stripe payment is processed online during checkout. ✅ DONE

Upon successful card payment, order status becomes Paid. ✅ DONE

Reserved seats become Sold and are permanently reserved to the order. ✅ DONE

GA quantities are decremented accordingly. ✅ DONE

Confirmation emails are sent after successful completion. ✅ DONE

17.1.3 Cash/Check Behavior

If attendee selects cash or check, order status becomes Pending Payment. ✅ DONE

Seats remain unavailable for 48 hours. ✅ DONE

Organizer can later mark the order paid from the Orders interface. ✅ DONE

If payment is not received in time, the order expires and seats are released. ✅ DONE (scheduled `orders:expire-offline-holds` expires cash/check orders past `expires_at`, releases held seats, and decrements held inventory)

17.1.4 Zero-Dollar Orders

Zero-dollar orders still proceed through the registration flow and create an order record. ✅ DONE

Zero-dollar orders still receive a QR code. ✅ DONE

Payment status should display as No Payment Required or Free. ✅ DONE

17.2 User Stories

As an attendee, I want to pay with card online so that my order is confirmed immediately. ✅ DONE

As an organizer, I want to accept cash or check so that I can support offline payment workflows. ✅ DONE

As an attendee receiving a free ticket, I want my registration processed without payment but still receive confirmation. ✅ DONE

17.3 Acceptance Criteria

Stripe card checkout completes and marks the order paid. ✅ DONE

Cash/check checkout creates a pending payment order with held seats. ✅ DONE

Zero-dollar orders are completed without payment processing and still generate confirmations. ✅ DONE

18. Post-Purchase Notifications, Ticket Details, and QR Code Distribution ✅ DONE

18.1 Business Requirements

Once registration is completed, the platform shall send ticket details and QR code communications by email. The final agreed model is that one QR code is generated per order, and that same QR code is sent to the buyer and to all attendees on the order. ✅ DONE

18.1.1 Confirmation Email Recipients

Buyer always receives the master confirmation, ticket details, and QR code. ✅ DONE

Attendees also receive ticket details and the same QR code that was sent to the buyer. ✅ DONE

The shared order-level QR code may be used multiple times up to the number of tickets in the order. ✅ DONE

18.1.2 QR Code Model

Exactly one QR code is generated per order, not per attendee ticket. ✅ DONE

QR code remains valid until all ticket quantities on that order are checked in. ✅ DONE

The QR code can be scanned multiple times to support group members arriving separately. ✅ DONE

18.2 User Stories

As a buyer, I want confirmation with QR code so that I can manage the entire order. ✅ DONE

As an attendee, I want my own email with ticket details and QR code so that I can arrive independently if needed. ✅ DONE

18.3 Acceptance Criteria

Buyer and attendees receive post-purchase emails. ✅ DONE

The same QR code is included across the order recipients. ✅ DONE

QR code remains usable until all quantities are checked in. ✅ DONE

19. Attendees Module: Orders

19.1 Business Requirements

The Attendees module shall include an Orders sub-tab. This is the organizer-facing operational table for ticket orders created online or entered manually. The Orders screen shall resemble the supplied screenshot and include summary columns, expandable detail rows, and a three-dot action menu. ✅ DONE

19.1.1 Orders Table Columns

Buyer Name ✅ DONE

Buyer Email ✅ DONE

Date ✅ DONE

Quantity ✅ DONE

Total Amount ✅ DONE

Payment Status ✅ DONE

Order ID ✅ DONE

Due Payment ✅ DONE

Discount Code ✅ DONE

Order Type ✅ DONE

19.1.2 Expanded Order Detail View

Holder/attendee names ✅ DONE

Holder/attendee emails ✅ DONE

Registration/ticket type ✅ DONE

Registration ID ✅ DONE

Amount paid ✅ DONE

Payment status ✅ DONE

Registration status ✅ DONE

Checked-in status/count where applicable ✅ DONE

19.1.3 Order Actions Menu

Edit buyer info ✅ DONE

Edit attendee names and emails ✅ DONE

Reassign seats ✅ DONE

Change ticket types ✅ DONE

Mark as Paid ✅ DONE

Apply/adjust payment ✅ DONE

Send payment link ✅ DONE

Cancel order ✅ DONE

Refund order or line items where allowed ✅ DONE

19.1.4 Offline Payment Workflow in Orders

Orders with balance due or pending payment must be visible and manageable from this screen. Organizer/admin can identify unpaid orders, receive cash/check externally, and then update the order to paid status, at which point seats become permanently reserved and no longer merely held. ✅ DONE

19.1.5 Order Editing and Recalculation

Changing ticket type recalculates order balance. ✅ DONE

If new total is higher, the order shows balance due. ✅ DONE

If new total is lower, organizer may issue refund or credit manually. ✅ DONE

Organizer can reassign a seat only to another available seat mapped to that ticket type. ✅ DONE

If changing to a different ticket type, the system must revalidate seat compatibility and pricing difference. ✅ DONE

19.2 User Stories

As an organizer, I want one order table where I can see all purchases and payment statuses so that I can manage the event efficiently. ✅ DONE

As an organizer, I want to edit order details without deleting and recreating the order so that I can handle customer service issues. ✅ DONE

As an organizer, I want to manually mark cash/check orders paid when I receive payment. ✅ DONE

19.3 Acceptance Criteria

Orders table displays the required columns. ✅ DONE

Order rows can expand to show registration-level detail. ✅ DONE

Action menu provides operational management actions. ✅ DONE

Mark as Paid updates the order status and associated seat status correctly. ✅ DONE

Editing ticket type or seat assignment recalculates the order where required. ✅ DONE


Reference screenshot: Orders table ✅ DONE (reference)


Reference screenshot: Orders row action menu ✅ DONE (reference)

20. Attendees Module: Add Attendees (Manual Order Entry)

20.1 Business Requirements

The Attendees module shall include an Add Attendees sub-tab for manual entry of ticket orders. This is used when the organizer or staff needs to create a registration without the attendee completing the public checkout flow. ✅ DONE

Organizer can manually enter buyer/attendee names, phone number, email, payment details, and ticket selection. ✅ DONE

If the organizer selects a paid or reserved seating ticket type, the organizer must select the seat during manual entry before the registration is completed. ✅ DONE

Manual offline orders follow the same 48-hour pending payment expiration logic unless marked paid at time of entry. ✅ DONE (manual cash/check orders set `expires_at`; scheduler expires them automatically)

20.2 User Stories

As an organizer, I want to manually add attendees so that I can register people who were not added through online checkout. ✅ DONE

As an organizer, I want reserved seats assigned during manual creation so that seating inventory remains accurate. ✅ DONE

20.3 Acceptance Criteria

Manual registrations can create valid orders. ✅ DONE

Reserved seating manual registrations require seat selection before completion. ✅ DONE

Manual offline unpaid orders expire after 48 hours if not marked paid. ✅ DONE (manual cash/check orders set `expires_at`; scheduler expires them automatically)

21. Attendees Module: Check In Attendees ✅ DONE

21.1 Business Requirements

The Attendees module shall include a Check In Attendees sub-tab. This is the event-day operational screen used by organizer, manager, or invited team members to check attendees in either by scanning the shared order QR code or by manually searching attendee/order records. ✅ DONE

21.1.1 QR Scan Behavior

Scanning the shared order QR code opens the order record. ✅ DONE

The check-in user is prompted to choose how many attendees from that order are currently checking in. ✅ DONE

The check-in associate can verify names and IDs before completing check-in. ✅ DONE (check-in actions require a confirmation step; UI shows matched order + remaining before submit)

If only one of four attendees is arriving, the associate selects one and checks in one attendee; the QR remains active for the remaining quantity. ✅ DONE

If all four are arriving, the associate can check in all four at once after verification. ✅ DONE

21.1.2 Partial Check-In Tracking

The order shall display check-in counts such as 1/4 checked in. ✅ DONE

That checked-in count should be visible everywhere appropriate for operations. ✅ DONE (check-in list shows checked-in fraction per order/attendee row)

The QR remains active until all ticket quantities on the order are checked in. ✅ DONE

21.1.3 Fully Used QR Behavior

If the QR code is scanned after all attendees on the order are already checked in, the system shall display: &#039;All attendees for this order are already checked in.&#039;

No further check-in is allowed without manual override. ⬜ TODO

21.1.4 Payment Gate for Check-In

The system must not allow check-in if payment is still due. ✅ DONE

Pending-payment or expired orders cannot be checked in unless an organizer/admin resolves payment and status first. ✅ DONE

21.1.5 Search-Based Check-In

If attendee does not have the QR code, the check-in user can search by first name, last name, phone number, or combinations thereof.

Search shall support partial matches. ✅ DONE

Phone number searches shall use normalized phone formatting. ✅ DONE

Search shall look across buyer records and attendee records because either may be the person physically arriving. ✅ DONE

The Orders data shall serve as the operational source for check-in and lookup. ✅ DONE

21.2 User Stories

As a check-in associate, I want to scan one QR code and check in part of a group so that families or groups arriving separately can still enter smoothly. ✅ DONE

As a check-in associate, I want to search by name or phone when a person forgot their QR code. ✅ DONE

As an organizer, I want unpaid orders blocked from check-in so that entry control remains financially accurate. ✅ DONE

21.3 Acceptance Criteria

Scanning QR opens the correct order record. ✅ DONE

Associate can check in any valid remaining quantity up to the number of tickets remaining on the order. ✅ DONE

The system shows already checked-in count and remaining count. ✅ DONE

Fully used QR scans display the already-checked-in message. ✅ DONE

Search-based lookup supports partial matches and normalized phone matching across buyer and attendee data. ✅ DONE

22. Order Status, Payment Status, and Registration Status Models

22.1 Business Requirements

The system shall maintain explicit order-level and registration-level statuses. These statuses must be visible in organizer operational screens and used to control payment, check-in, and inventory behavior. ✅ DONE

22.1.1 Order Statuses

Draft ✅ DONE

Pending Payment ✅ DONE

Paid ✅ DONE

No Payment Required / Free ✅ DONE

Expired ✅ DONE

Cancelled ✅ DONE

Refunded ✅ DONE

Partially Refunded ✅ DONE

22.1.2 Payment Status Logic

Stripe-paid orders become Paid upon successful charge capture. ✅ DONE

Cash/check orders remain Pending Payment until organizer marks them paid. ✅ DONE

Free orders become No Payment Required/Free. ✅ DONE

Expired offline unpaid orders transition to Expired automatically. ✅ DONE (scheduled `orders:expire-offline-holds`)

Partially edited orders with additional balance due may reflect Balance Due or Partially Paid style states at the business logic level. ✅ DONE

22.1.3 Registration Status Logic

Registered ✅ DONE

Checked In (partial or full at order level depending on display design) ✅ DONE

Cancelled ✅ DONE

Refunded where applicable ✅ DONE

22.2 User Stories

As an organizer, I want statuses visible and meaningful so that I know which orders require follow-up and which attendees can be checked in. ✅ DONE

22.3 Acceptance Criteria

Statuses update correctly when payment, cancellation, refund, or expiration actions occur. 🟨 PARTIAL (offline expiry is automated; other status transitions/refund edge cases still not fully verified)

Check-in eligibility is tied to valid paid/free status. ✅ DONE

Inventory behavior reflects order status changes. ✅ DONE

23. Refunds, Cancellations, and Payment Adjustments

23.1 Business Requirements

Refunds and cancellations must support real operational behavior while preserving inventory accuracy and an audit trail. ✅ DONE

23.1.1 Refund Rules

Refunds must be tied to specific ticket line items, not only raw order dollar amounts. ✅ DONE

For Stripe orders, organizer can issue full refund or partial refund. 🟨 PARTIAL (refund records exist; Stripe refunds not fully confirmed end-to-end)

If fully refunded and the event has not started and no attendee on that line/order has checked in, seats/ticket inventory should be released back to inventory. ✅ DONE

If partially refunded, organizer must choose which ticket line items are refunded; only those line items release inventory. ✅ DONE

If any attendee on the order has already checked in, full refund should be blocked by default and require admin override. 🟨 PARTIAL (blocked; override not implemented)

Partial refund should only be allowed for attendees/ticket lines not yet checked in. ✅ DONE

23.1.2 Cancellation Rules

Organizer can cancel unpaid orders. ✅ DONE

Cancelled orders remain in the system for audit purposes and are not hard-deleted. ✅ DONE

Expired unpaid cash/check orders release inventory automatically. ✅ DONE (scheduled `orders:expire-offline-holds` releases seats and decrements `quantity_held`)

23.1.3 Payment Adjustments

Organizer can apply/adjust payment from the order actions menu. ✅ DONE

If organizer changes the ticket type and the new total is higher, the order shows balance due. ✅ DONE

If the new total is lower, organizer may issue refund or credit manually. ✅ DONE

23.2 User Stories

As an organizer, I want to refund or cancel orders responsibly so that finances and inventory stay accurate. ✅ DONE

As an organizer, I want payment adjustments available when a guest changes ticket type or pays later. ✅ DONE

23.3 Acceptance Criteria

Refunds are tied to ticket line items. ✅ DONE

Inventory is released only when business rules allow. ✅ DONE

Checked-in registrations are protected from inappropriate refund scenarios without override. ✅ DONE

24. Platform Admin Oversight Requirements ✅ DONE

24.1 Business Requirements

The Platform Admin experience shall allow administrative oversight of all organizer accounts and all events. Although the MVP emphasis is organizer functionality, the admin requirement captured by the user is broad visibility into user and event data. ✅ DONE

Admin can view all users. ✅ DONE

Admin can see event counts per user. ✅ DONE

Admin can review whether users are on free or paid models once billing is introduced. ⬜ TODO

Admin can inspect a user&#039;s profile. ✅ DONE

Admin can click into events and see tickets, ticket types, floor plans, discount codes, and pricing. ✅ DONE

Admin can see effectively everything a user would be able to do for support and administrative purposes. 🟨 PARTIAL

24.2 User Stories

As a platform admin, I want complete visibility into user and event data so that I can support the platform and resolve issues. ✅ DONE

24.3 Acceptance Criteria

Admin can navigate into any user and event. ✅ DONE

Admin can view event operational data equivalent to organizer-level visibility. 🟨 PARTIAL

25. Search, Audit Logs, and Operational Traceability ✅ DONE

25.1 Business Requirements

The platform must support operational traceability for order changes, seat changes, payment changes, and check-in actions. ✅ DONE

25.1.1 Search Requirements

Search supports partial matches. ✅ DONE

Search normalizes phone formats. ✅ DONE

Search spans buyer and attendee records. ✅ DONE

Search is available for attendee lookup and check-in. ✅ DONE

25.1.2 Audit Log Requirements

System tracks who made a change. ✅ DONE

System tracks what changed. ✅ DONE

System tracks when the change was made. ✅ DONE

Important examples include seat changed from A12 to B14, ticket changed from VIP to GA, payment updated, status changed, or attendee info edited. ✅ DONE

25.1.3 Check-In Traceability

Every check-in action should log order, quantity checked in, timestamp, and staff user if available. ✅ DONE

Order should surface cumulative checked-in count such as 1/4 checked in. ✅ DONE

25.2 User Stories

As an organizer, I want to know who changed an order or seat assignment so that I can resolve disputes and errors. ✅ DONE

As an operations team member, I want fast lookup and traceability so that guest support is efficient. ✅ DONE

25.3 Acceptance Criteria

Search returns results across buyers and attendees. ✅ DONE

Audit records exist for key transactional changes. ✅ DONE

Check-in actions are traceable by order and quantity. ✅ DONE

26. Publish Validation and Event URL Rules

26.1 Business Requirements

Publishing the event publicly must be subject to validation. The event URL is created earlier, but the event should not be considered fully public until publish succeeds. ✅ DONE

Reserved-seat ticket types cannot go live unless they are mapped to active seat inventory. ✅ DONE

Event cannot publish if no valid ticket types exist. ✅ DONE

Required event details must be populated. 🟨 PARTIAL

Event URL/subdomain must be valid and unique. 🟨 PARTIAL (slug uniqueness enforced; subdomain not implemented)

Preview remains available even when publish validation fails. ✅ DONE

26.1.1 Event URL Rules

Public event URL uses subdomain format. ⬜ TODO

Subdomain is reserved during event creation. ⬜ TODO

Public event preview uses that same event URL context. ⬜ TODO

Preview and publish must be logically distinct. ✅ DONE

26.2 User Stories

As an organizer, I want preview available before publish so that I can validate the attendee experience first. ✅ DONE

As a platform owner, I want publish validation to prevent broken public events. ✅ DONE

26.3 Acceptance Criteria

Event cannot publish if seating/ticket dependencies are invalid. ✅ DONE

Event preview still works before publish. ✅ DONE

Public event page becomes accessible only when publish conditions are met. ✅ DONE

27. Explicit MVP Limitations and Future Enhancements

27.1 Business Requirements

The following items were intentionally identified as future enhancements and should not block the MVP implementation, but they should be preserved as explicit roadmap requirements. ✅ DONE

27.1.1 Multi-Event Organizations - Future Enhancement

Organizations as containers with multiple users, events, and billing. ⬜ TODO (future enhancement)

Organization owner/admin roles. ⬜ TODO (future enhancement)

Centralized team management and shared events. ⬜ TODO (future enhancement)

27.1.2 White Labeling and Custom Domains - Future Enhancement

Allow organizations to use custom domains for event pages. ⬜ TODO (future enhancement)

Allow removal/replacement of Azenia branding. ⬜ TODO (future enhancement)

Allow custom logos, colors, and email branding. ⬜ TODO (future enhancement)

27.1.3 Configurable Extra Attendee Questions - Future Enhancement

Organizer-defined custom questions such as company, dietary restrictions, or notes. ⬜ TODO (future enhancement)

These are not required for MVP. ✅ DONE

27.1.4 Multi-Day Seating Variations - Future Enhancement

MVP does not support different seating charts per day within one event. ✅ DONE

Workaround for MVP is to create separate events for separate days if seat maps differ. ✅ DONE

27.1.5 Waitlist - Not Needed for MVP

Waitlist behavior is not required in MVP and should not be treated as a required deliverable. ✅ DONE

27.2 User Stories

As a future enterprise customer, I want organizations and white labeling so that my team and brand can operate events on the platform. ⬜ TODO (future enhancement)

27.3 Acceptance Criteria

Future enhancements are documented but do not alter MVP scope. ✅ DONE

MVP implementation may leave extensibility hooks where practical. 🟨 PARTIAL

28. Mobile, Responsiveness, and Non-Functional Requirements

28.1 Business Requirements

Everything should be built mobile-friendly. Organizer and attendee experiences must support responsive layouts. The attendee purchase experience, especially seat selection, must remain usable on phones and tablets. 🟨 PARTIAL

Responsive layouts for public event page, ticket selection, attendee forms, checkout, and check-in lookup. 🟨 PARTIAL

Seat map supports zoom and pan on mobile. 🟨 PARTIAL

Operational screens remain legible and usable on smaller widths where practical. 🟨 PARTIAL

The platform must be reliable under concurrent seat selection scenarios. ✅ DONE

28.2 User Stories

As an attendee, I want to buy tickets from my phone without usability issues. 🟨 PARTIAL

As a check-in associate, I want lookup and scan workflows that function on mobile-capable devices if required. 🟨 PARTIAL

28.3 Acceptance Criteria

Core attendee purchase flow is responsive. 🟨 PARTIAL

Seat map interactions remain usable on mobile. 🟨 PARTIAL

Operational flows remain usable at common tablet/laptop breakpoints. 🟨 PARTIAL

29. Final Implementation Summary

29.1 Business Requirements

The MVP implementation must deliver a coherent, end-to-end event commerce and operations system. The organizer configures the event, builds the website, creates tickets, maps seats, publishes the event, receives orders, manages payments, and checks attendees in using a shared order-level QR code. The attendee enters from a public event page, selects tickets/seats, enters attendee details, pays or selects an approved payment method, and receives confirmation. ✅ DONE

29.2 Core End-to-End Flow Summary

Organizer creates event and reserves subdomain URL. ⬜ TODO (currently slug/path-based public URLs)

Organizer configures event details and public website. ✅ DONE

Organizer creates ticket types and enables seat selection where needed. ✅ DONE

Organizer uses venue designer to create seat inventory and map seats to ticket types. 🟨 PARTIAL (core seat planner exists; full parity not fully audited)

Organizer previews and publishes event. 🟨 PARTIAL (preview + publish readiness exists; full URL rules/subdomain not implemented)

Attendee visits public event page and clicks Register. ✅ DONE (via public slug routes)

Attendee completes Tickets &amp; Seats, Attendee Details, and Checkout steps. ✅ DONE

Order is created, payment status assigned, seats/inventory updated, emails and QR code sent. ✅ DONE

Organizer manages orders and attendees from dashboard. ✅ DONE

Check-in associates scan QR or search by buyer/attendee details to check guests in. ✅ DONE

29.3 Acceptance Criteria

The documented organizer and attendee flows are implementable without contradiction. ✅ DONE

Engineering can build against these rules without requiring major business logic assumptions. ✅ DONE

QA can derive test cases from these requirements. ✅ DONE

Appendix A. Screenshot References Included in Document

The following screenshots were included where most applicable to the requirements and should be used as visual references, not as replacements for the written requirements.


Event element selection ✅ DONE (reference)


Fundraising tool selection ✅ DONE (reference)


Event creation detail screen ✅ DONE (reference)


Event overview dashboard ✅ DONE (reference)


Left navigation ✅ DONE (reference)


Event details page ✅ DONE (reference)


Event website builder ✅ DONE (reference)


Public event page preview ✅ DONE (reference)


Tickets &amp; Seats step ✅ DONE (reference)


Attendee Details step ✅ DONE (reference)


Orders table ✅ DONE (reference)

