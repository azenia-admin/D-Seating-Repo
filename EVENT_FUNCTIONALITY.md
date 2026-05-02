# Event Functionality (Extracted from PRD)

Source: `Azenia_PRD_Detailed_Final.md`
Scope: Sections **4 → 10** (exact text as in PRD).

4. Organizer Event Dashboard Landing

4.1 Business Requirements

Upon organizer login, the system shall display an event listing dashboard. This screen shall show all events created by the organizer. The default view shall display active or upcoming events sorted chronologically. The dashboard shall also provide a way to view historical or past events. If the organizer has not created any events, the screen shall display an empty state with a create-event call to action.

This screen should visually resemble the organizer dashboard references provided by the user, where the organizer can immediately understand whether events exist and whether they should create a new event.

4.2 User Stories

As an organizer, I want to see all of my events in one place so I can quickly continue working on an existing event or create a new one.

As an organizer with no events yet, I want a clear prompt to create my first event.

4.3 Acceptance Criteria

The dashboard defaults to active/upcoming events.

Events are ordered chronologically.

Past events are accessible through a separate view or tab.

A Create Event Now action is visible when no events exist and may also remain visible generally.

5. Event Creation Wizard

5.1 Business Requirements

The event creation flow shall use a multi-step wizard. The intent of this wizard is to quickly scaffold an event and its feature set before the organizer lands on the event dashboard. The screens shall follow the flow demonstrated in the supplied screenshots.

5.1.1 Step 1 - Select Event Elements

The organizer shall be able to select one or more event elements, such as Registration, Fundraising, Expo, Sessions, Networking, and Main Stage Sessions or similar modules. These selections are not decorative. They shall drive downstream module enablement in the event dashboard, public website tabs, and data model availability.

Registration enables ticketing, checkout, and attendee/order flows.

Fundraising enables fundraising tools.

Expo enables exhibitor-oriented content and navigation tab visibility.

Sessions/Main Stage/Agenda-related modules enable agenda/session-related areas.

Networking enables networking-related content areas.

5.1.2 Step 2 - Conditional Fundraising Tool Selection

If the organizer selected Fundraising in the prior step, the system shall present an additional screen asking which fundraising tools are needed. Options include Donation Page, Auction, Fund a Need, Raffle, Text to Give, and Select All. The selections shall persist to the event configuration and may enable future modules and public tabs.

5.1.3 Step 3 - Event Details

The organizer shall enter the base event details: event name, event URL slug/subdomain, start date and time, end date and time, timezone, and location. The event URL shall be auto-generated and based on the product domain using subdomain format, not path format.

Event URL format shall be subdomain-based, for example event-name.azeniaseating.com or equivalent domain branding when finalized.

Slug shall be globally unique within the platform domain.

Slug shall be lowercase and hyphen-separated; no spaces.

The event record shall be created at this step and the URL reserved immediately.

5.1.4 Event Creation Output

Once the wizard is completed, the system shall create the event and direct the organizer to the event overview dashboard. The event URL must already exist at this point and should be available for preview even if the event is not yet published.

5.2 User Stories

As an organizer, I want to pick the features my event needs so that the dashboard only exposes relevant modules.

As an organizer, I want the event URL created for me so that I do not have to manually create a public event page.

As an organizer, I want to land on a dashboard immediately after creation so that I can continue configuring the event.

5.3 Acceptance Criteria

Selected modules persist after event creation.

Conditional fundraising tool screen only appears when Fundraising is selected.

The event cannot be created without required details.

A unique event subdomain is reserved during creation.

Organizer is redirected to the new event dashboard after successful creation.


Reference screenshot: Event element selection step


Reference screenshot: Fundraising tool selection step


Reference screenshot: Event detail creation step

6. Event Overview Dashboard

6.1 Business Requirements

After creation, each event shall have an overview dashboard. This dashboard is the organizer&#039;s home base for managing the event. It shall display the event summary, publish button, preview event site button, quick setup shortcuts, registration metrics, and status of event features.

The organizer must be able to preview the attendee-facing event site at any time, regardless of how complete the event configuration is. The goal of the dashboard is to provide a clear management cockpit for configuring and publishing the public event registration site.

6.1.1 Dashboard Summary Elements

Event name and image/logo.

Date and time summary.

Event format.

Organizer summary.

Publish action.

Preview Event Site action.

Quick actions such as Create Tickets, Customize Landing Page, Add Session, Add Speakers, Add Team Members.

Registration summary including ticket count, tickets sold, attendees, add-ons, and agenda status where available.

Feature availability/status panel.

6.1.2 Preview and Publish Rules

Preview must work even if the event is incomplete.

Preview routes to the event URL in draft/preview mode or draft-content rendering mode.

Publish makes the event publicly accessible based on publishing validation rules.

Preview and Publish are distinct actions.

6.2 User Stories

As an organizer, I want a dashboard summary so that I know what parts of the event are configured and what still needs setup.

As an organizer, I want to preview the attendee-facing site at any time so I can see exactly what the attendee experience looks like.

6.3 Acceptance Criteria

Overview shows event-level summary information and setup shortcuts.

Preview button is available even before publish.

Publish action is blocked if publish validation fails.

Overview reflects registration and attendee data as orders are created.


Reference screenshot: Event overview dashboard

7. Event Dashboard Navigation Structure

7.1 Business Requirements

Each event dashboard shall use a persistent left navigation structure. This navigation shall expose major modules and submodules used to configure the event and operate it once sales begin. The navigation structure shall be visually similar to the screenshots provided by the user.

Overview

Analytics

Event Details

Event Design

Registration

Attendees

Event Content

Text to Give

Sponsors

Meetings

Engage

Settings

Certain modules may be enabled or disabled based on the event elements selected during event creation. In MVP, the navigation may still display major categories, but feature dependency logic shall drive whether underlying functionality is active.

7.2 User Stories

As an organizer, I want a persistent left navigation so I can quickly move between event setup areas.

As an organizer, I want related sub-pages grouped together so I can understand where to configure tickets, attendees, and event content.

7.3 Acceptance Criteria

Navigation is persistent inside an event.

Active section is visually highlighted.

Sub-pages are grouped under major modules such as Registration and Attendees.


Reference screenshot: Event dashboard left navigation

8. Event Details Module

8.1 Business Requirements

The Event Details page shall expose the foundational event configuration fields and enabled features for an existing event. This page shall include editable fields for event name, organizer, start and end dates/times, event format, event type if used, location, and feature cards/toggles. It shall also include event logo and pre-event access timing where applicable based on the references supplied.

8.1.1 Required Editable Fields

Event Name

Organizer

Event Starts date and time

Event Ends date and time

Timezone

Event Format

Event Type if applicable

Location

Event Logo image

8.1.2 Feature Card Configuration

The Event Details page shall reflect which event modules are active for this event. The organizer shall be able to visually see enabled modules, such as Main Stage Sessions, Sessions and Workshops, Networking, Expo, and similar cards. These cards represent event experience areas and must stay synchronized with the original feature choices and later event configuration.

8.1.3 Additional Event Flags

Allow attendees to access the event app or event hub after the event ends, if applicable.

Private Event toggle, which makes the event URL unlisted and unsearchable if supported.

Pre-event access start timing where relevant.

8.2 User Stories

As an organizer, I want to edit event metadata after creation so that I can refine details without recreating the event.

As an organizer, I want to see which event modules are active so that I know what attendee-facing components are expected to appear.

8.3 Acceptance Criteria

Organizer can edit event name, timing, location, and branding from Event Details.

Feature cards reflect configured modules.

Changes save correctly and propagate to public event pages where relevant.


Reference screenshot: Event Details page


Reference screenshot: Expanded Event Details layout

9. Event Design Module and Public Website Builder

9.1 Business Requirements

Event Design is a crucial module. This module shall control the attendee-facing landing page and the content that appears on the public event site before a user begins registration. The organizer must be able to edit the About tab content using rich text editing controls, upload or change header images and event images, configure visible website tabs, and preview how the landing page will look once published.

9.1.1 Event Website Builder

Supports a basic website builder experience with a live preview area.

Allows selecting or applying a base theme/template.

Allows configuration of visible navigation tabs, including About, Agenda, Sponsors, Speakers, Exhibitors, Donate, and Venue Map.

Allows rich text editing of the About/Description content including text formatting, links, images, videos, or embeds if supported later.

Allows editing of event hero/header image and event card image.

Shows a preview of the event registration card, event details, and content sections as the organizer edits them.

9.1.2 Data Synchronization

The website builder must stay synchronized with data entered elsewhere in the event dashboard. For example, when the organizer later creates speakers, sponsors, sessions, or venue map content in their respective modules, those website tabs should reflect that data when the organizer returns to Event Design or previews the public event site.

About tab content comes from Event Design rich text content.

Agenda tab content comes from sessions or agenda modules.

Sponsors tab content comes from sponsor data.

Speakers tab content comes from speaker data.

Exhibitors tab content comes from expo/exhibitor data if enabled.

Venue Map may eventually connect to venue or seating output where appropriate.

9.1.3 Public Contact Display

The public event site shall show organizer name and support email. Phone number is optional. The site shall not require direct personal phone numbers.

9.1.4 Public Registration States

The event public page shall behave according to the final registration state rules below.

| State | Behavior |
| --- | --- |
| Unpublished | Event page is not publicly accessible. Organizer preview remains accessible. |
| Published - Registration Opens Later | Public page is accessible. Register button is disabled. Message displays registration open date and time. |
| Published - Registration Open | Public page is accessible. Register button is enabled if at least one public ticket type is purchasable. |
| Published - Sold Out | Register button is disabled when no purchasable public ticket types are currently available for sale. |
| Published - Registration Closed | Register button is disabled. Message indicates registration is closed. |
| Published - Event Ended | Register button is disabled. Message indicates the event has ended. |

The public page shall show a price range rather than only the lowest ticket price.

9.2 User Stories

As an organizer, I want to visually design the event landing page so that attendees see a polished registration experience.

As an organizer, I want other configured event modules to automatically appear on the public site so that I do not have to enter duplicate content.

As an attendee, I want to understand the event details, schedule, and related content before I register.

9.3 Acceptance Criteria

Organizer can edit About content with rich text controls.

Organizer can change event images and website appearance settings available in MVP.

The public page reflects synchronized content from other modules.

Register button state follows registration availability rules.

Organizer contact details display on the public page.


Reference screenshot: Event Design website builder


Reference screenshot: Public event page preview


Reference screenshot: Public event page

10. Event Design Sub-Tab: Setup Tickets and Venue Designer

10.1 Business Requirements

Under Event Design, there shall be a Setup Tickets sub-tab or equivalent area where the organizer can access the event venue designer. This designer is a core requirement and must deliver the same functionality as the organizer-facing seating software previously created and hosted at https://seatingplansoftware.pages.dev/.

10.1.1 Designer Functional Parity Requirements

Create and edit seating layouts for event venues.

Create sections, rows, and seats.

Support common venue objects such as seats, tables, or grouped seating structures if already present in the source designer.

Allow drag-and-drop placement.

Allow zoom and pan over the design canvas.

Allow alignment, selection, movement, and section mapping behaviors functionally equivalent to the prior product.

Allow assigning seats or sections to specific ticket types.

Allow saving draft layout changes.

Require explicit save and publish behavior before public seat inventory is updated, especially once tickets are on sale.

10.1.2 Venue-to-Ticket Mapping

The venue designer is the system of record for reserved seat inventory. The organizer shall use the venue designer to assign seats and/or sections to ticket types. The attendee-facing seat legend and seat availability behavior shall pull from the venue designer state.

10.1.3 Draft and Publish Behavior for Layout Changes

Changes in the venue designer remain in draft until saved/published by the organizer.

If tickets are already on sale or seats are already sold, the system must warn the organizer before destructive seating changes.

Existing sold seat assignments must not be broken by layout changes.

10.2 User Stories

As an organizer, I want a venue designer inside the event setup so that I can build the seating chart for attendees to use during registration.

As an organizer, I want seats assigned to ticket types so that attendees only see seats they are allowed to purchase.

10.3 Acceptance Criteria

Organizer can open the venue designer from event setup.

Layout changes can be saved in draft and later published.

Seat-to-ticket mappings from the venue designer drive attendee seat selection behavior.
