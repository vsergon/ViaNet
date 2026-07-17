# ViaNet Role and Permission Matrix

## Role Principles

ViaNet uses a tenant-based administration model.

- Super Admin owns the platform, tenant lifecycle, security, subscriptions, and cross-organization support.
- Organization Admin owns one organization's portal, members, access experience, media, vouchers, ads, notices, sessions, and analytics.
- Organization Admins must never view, edit, export, or delete another organization's data.
- Super Admins may inspect tenant data for support and compliance, but day-to-day portal editing belongs to the Organization Admin.

## Roles

### Super Admin

The Super Admin is the ViaNet operator. This role controls platform-level configuration, tenant activation, subscription rules, global integrations, security, infrastructure, and support visibility.

### Organization Admin

The Organization Admin is the tenant operator. This role controls the organization's branded captive portal and the operating data needed for that portal.

## Permission Matrix

| Module | Super Admin | Organization Admin |
| --- | --- | --- |
| Organizations | Create, view, update, suspend, delete, assign plan | View own organization profile only |
| Organization admins | Create, update, disable, reset access, assign to organization | No platform user management by default |
| Platform settings | Full control | No access |
| Subscription plans | Configure and enforce | View active plan only |
| Portal branding | Support any organization when needed | Full control of own portal logo, banner, and colors |
| Portal pages | Inspect/support any organization | Create, update, publish, archive own portal pages |
| Media assets | Inspect/support and enforce limits | Upload, view, delete own media assets |
| Advertisements | Inspect/support and enforce limits | Create, update, activate, deactivate, delete own ads |
| Campaigns | Inspect/support and enforce limits | Create, update, schedule, activate, deactivate own campaigns |
| Members | Inspect/support | Create, update, suspend, delete, import/export own members |
| Member groups | Inspect/support | Create, update, delete own member groups |
| Access profiles | Configure platform defaults | Create, update, assign own organization access profiles |
| Vouchers | Inspect/support and enforce limits | Create, update, revoke, delete own vouchers |
| Notices | Inspect/support | Create, update, publish, expire own notices |
| WiFi sessions | View all for support | View and terminate own organization sessions |
| Router operations | Configure global defaults and support | Limited own-organization operations only |
| MPESA/payments | Configure credentials and webhook health | View own payment records where enabled |
| Analytics | Platform-wide analytics | Own organization analytics only |
| Audit logs | View all audit logs | View own organization audit logs only |
| Backups | Full control | No access |
| Security settings | Full control | No access unless explicitly delegated |

## Organization Portal Ownership

Organization Admins should control:

- Portal logo
- Portal banner
- Brand colors
- Splash page content
- Login page content
- Terms page content
- Success page content
- Custom support text
- Advertisement media
- Campaign scheduling
- Voucher access rules
- Member access data

They should not control:

- Global ViaNet branding
- Billing plan definitions
- Other organizations
- Platform credentials
- Global backup or security behavior
- Cross-tenant reports

## Implementation Rules

- Every tenant-owned model must include `organization_id`.
- Every tenant-owned model should use tenant scoping or an equivalent policy check.
- File uploads must be stored under organization-specific paths.
- Admin navigation should expose only modules that match the authenticated user's role.
- Super Admin features should live in the Super Admin panel.
- Organization Admin features should live in the Organization Admin panel.
- Any future subroles should refine Organization Admin permissions without weakening tenant isolation.

## Future Subroles

If the product needs finer permissions later, introduce organization subroles:

- Organization Owner: full organization control.
- Portal Manager: branding, portal pages, notices.
- Marketing Manager: advertisements, campaigns, media.
- Support Agent: members, vouchers, sessions.
- Analyst: read-only analytics and reports.

These should be implemented as permissions inside the tenant, not as replacements for the Super Admin and Organization Admin boundary.
