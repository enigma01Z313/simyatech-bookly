=== Simyatech Bookly Access Restriction ===
Requires: Bookly 28+, PHP 7.2+

Limits Bookly staff members and Bookly supervisors to a read-only calendar.

== Who is restricted ==

* Restricted: any user linked to a Bookly staff member, and any user with the
  "manage_bookly_appointments" capability (Bookly Supervisor role).
* Not restricted: WordPress administrators (manage_options), Bookly
  Administrators (manage_bookly) and users with the "Daroon Staff" role
  (matched by its display name or the slug daroon_staff). They keep Bookly's
  normal access, exactly as without this plugin.
* Customer features are never restricted: the customer cabinet, own bookings,
  cancel / reschedule, customer profile and every other Bookly feature open to
  customers work as before for everyone, staff who are also customers included.

== What a restricted user gets ==

* Bookly > Calendar, read-only. Each entry shows the time, the service name,
  the customer name and the appointment status. Nothing else.
* Bookly > Profile (their own staff profile and working hours), if Bookly is
  set to allow staff to edit their profile.

== What is removed ==

* The appointment editor: no opening, creating, editing, deleting, and no
  status changes.
* Prices, payments, customer phone / email / notes, internal notes, custom
  fields.
* The Appointments, Customers, Payments, Packages and all other Bookly pages,
  from the menu and by direct URL.
* All Bookly AJAX endpoints behind those screens (refused with HTTP 403).
* The Staff Cabinet appointments list shortcode and its CSV export; the Staff
  Cabinet calendar shortcode is forced read-only.
* The Bookly mobile staff app, except for administrators and Daroon Staff.

== Not covered ==

This plugin controls what Bookly shows on the website. It does not change:

* Email / SMS notifications Bookly sends to staff. Edit those templates under
  Bookly > Email Notifications if they contain customer details.
* Events Bookly writes into a staff member's Google / Outlook calendar. Edit
  the event templates under Bookly > Settings.

== Filters ==

* sbr_is_restricted ( bool $restricted, int $user_id )
* sbr_calendar_template ( string $template, string $kind )  'one' | 'many'
* sbr_allowed_pages ( string[] $slugs )
* sbr_allowed_ajax ( array $handlers )  class => true | method names
* sbr_allow_mobile_cabinet ( bool $allow, $auth )
* sbr_exempt_roles ( string[] $roles )  role slugs that are never restricted

== Changelog ==

= 1.1.1 =
* Daroon Staff role is matched more loosely: by slug or display name,
  ignoring case, spaces, "_" and "-", and the "Darron" spelling.
* Refusals from this plugin now name the plugin and its version, so they can
  be told apart from errors raised by other plugins.

= 1.1.0 =
* Users with the "Daroon Staff" role are no longer restricted: Bookly pages,
  AJAX, full calendar details, the appointment editor, Staff Cabinet
  shortcodes and the mobile app work for them as before.
* Bookly customer features (anything Bookly opens to customers or any
  logged-in user) are never blocked, for anyone.

= 1.0.0 =
* First release.
