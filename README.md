# Training Calendar for WooCommerce

Schedule training sessions and show them on a month, week and day calendar. Each session has its own title, one-off dates or a weekly recurring schedule, a location, and an optional link to a WooCommerce product.

**License:** GPL-2.0-or-later · **Version:** 1.1.1 · **Requires:** WordPress 6.0+, PHP 7.4+ · WooCommerce is only needed for product links

## Installation

1. Back up the site and test on staging first.
2. Deactivate any older copy of Training Calendar. Your sessions are kept.
3. Go to **Plugins > Add New > Upload Plugin**, choose the zip and activate it.
4. Check every session's title. The calendar shows these titles, where version 1.0 showed the product name.

## Usage

1. **Training Sessions → Add New**. The title is what visitors see on the calendar.
2. Fill in **Manual Dates**, **Recurring Training** (start date, end date and at least one day), or both.
3. Add a **Location** and, if you want one, a **WooCommerce Product**. The default is **None**.
4. Publish.

| Shortcode | Shows |
|---|---|
| `[training_calendar]` | The calendar |
| `[todays_training_events]` | Today's sessions as cards |

## Settings

**Training Sessions → Settings**

| Setting | Default |
|---|---|
| Clicking a session on the calendar opens its linked product | Off |
| Show a "View / Book" button on today's sessions that have a product | On |
| Also show sessions as cards in the all-day row in week and day views | On |

A session without a product is never clickable.

## Known limits

- The calendar highlights today in the visitor's own time zone. Today's session cards use the site's time zone.
- It shows sessions and links to products. It does not count places or take bookings itself.

## Changelog

### 1.1.1
- Fixed: the calendar did not appear in block themes.

### 1.1.0
- The product link is optional, with a **None** choice. Sessions without a product are shown.
- Events use the session's own title. The product name is used only if the title is empty.
- Click-through is a setting, off by default.
- FullCalendar 6.1.22 is bundled; nothing loads from a CDN.
- Scripts and styles load only on pages that use a shortcode.
- Today's session cards follow the site's time zone.
- Titles and locations are escaped, and saved dates, times and days are validated.
- Manual dates have a Remove button. Sessions can run past midnight.
- The calendar loads only the visible dates. Strings are translatable.

## Third-party

FullCalendar by Adam Shaw, MIT License. See `assets/vendor/fullcalendar/LICENSE.md`.

## Author

**Muhammad Hamad** — [mrhammad.com](https://mrhammad.com) · Developed at [Innovatek Solutions](https://innovateksol.com)
