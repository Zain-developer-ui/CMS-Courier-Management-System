# FASTER Courier Management System
## Designer Guide

---

## Design Overview

FASTER ka design **dark theme** par based hai jisme orange accent color use hota hai. Public website aur dashboard dono alag CSS files use karte hain.

---

## Color Palette

### Primary Colors
| Name | Hex | Use |
|------|-----|-----|
| Brand Orange | `#FF4800` | Buttons, links, accents, icons |
| Dark Background | `#0d1117` | Main page background |
| Card Background | `#161b22` | Cards, panels |
| Border Color | `#30363d` | Borders, dividers |

### Text Colors
| Name | Hex | Use |
|------|-----|-----|
| Primary Text | `#e6edf3` | Headings, main content |
| Secondary Text | `#8b949e` | Descriptions, labels |
| Muted Text | `#6c757d` | Placeholders, hints |

### Status Colors
| Status | Color | Hex |
|--------|-------|-----|
| Pending | Yellow/Warning | `#d29922` |
| Picked Up | Blue/Info | `#2f81f7` |
| In Transit | Purple | `#8957e5` |
| Out for Delivery | Orange | `#FF4800` |
| Delivered | Green | `#3fb950` |
| Cancelled | Red | `#f85149` |

### Role Colors
| Role | Color | Hex |
|------|-------|-----|
| Admin | Red | `#f85149` |
| Customer | Blue | `#2f81f7` |
| Agent | Green | `#3fb950` |
| Staff | Yellow | `#d29922` |

---

## Typography

```css
font-family: 'Poppins', sans-serif;
/* Weights used: 300, 400, 500, 600, 700, 800, 900 */
```

Google Fonts se load hota hai:
```html
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
```

---

## CSS Files

### 1. `css/style.css` — Public Website
- Bootstrap 4 based
- Homepage, tracking, login, signup pages
- Navbar, footer, hero sections
- `.btn-primary` → orange color override

### 2. `css/dashboard.css` — Admin/Agent/Staff/User Panels
- Custom dark sidebar
- Dashboard cards (`.ds-card`)
- Topbar (`.ds-topbar`)
- Tables, badges, forms

### 3. `css/modern.css`
- Extra utility classes
- Modern card styles
- Animation helpers

---

## Dashboard Layout Structure

```
┌─────────────────────────────────────────┐
│  .ds-sidebar (fixed left, 240px wide)   │
│  ┌───────────────────────────────────┐  │
│  │ Brand Logo + Name                 │  │
│  │ User Avatar + Name + Role         │  │
│  │ Navigation Links (role-based)     │  │
│  └───────────────────────────────────┘  │
├─────────────────────────────────────────┤
│  .ds-main (margin-left: 240px)          │
│  ┌───────────────────────────────────┐  │
│  │ .ds-topbar (page title + actions) │  │
│  ├───────────────────────────────────┤  │
│  │ .ds-content (main page content)   │  │
│  └───────────────────────────────────┘  │
└─────────────────────────────────────────┘
```

Mobile par sidebar hidden hoti hai aur hamburger button se open hoti hai.

---

## Key CSS Classes

### Sidebar
```css
.ds-sidebar        /* Fixed left sidebar */
.ds-sidebar.open   /* Mobile mein open state */
.sidebar-overlay   /* Mobile dark overlay */
.sidebar-toggle    /* Hamburger button */
.ds-nav a.active   /* Active menu item */
.nav-section       /* Section heading in nav */
```

### Dashboard Cards
```css
.ds-card           /* Stat card container */
/* Inline styles use hote hain cards mein */
/* background: rgba(color, 0.1) pattern */
```

### Topbar
```css
.ds-topbar         /* Top bar of dashboard */
.page-title        /* Page heading in topbar */
.topbar-right      /* Right side actions */
.btn-icon          /* Icon-only button */
```

### Status Badges
```php
// PHP array for badge colors:
$sbadge = [
    'pending'          => 'warning',
    'picked_up'        => 'info',
    'in_transit'       => 'primary',
    'out_for_delivery' => 'purple',
    'delivered'        => 'success',
    'cancelled'        => 'danger'
];
// Use: <span class="badge badge-{$sbadge[$status]}">
```

---

## Public Website Sections

### Homepage (`index.php`)
1. **Topbar** — Contact info + social links (dark bg `#060810`)
2. **Navbar** — Logo + navigation links
3. **Hero Section** — Full-width banner with CTA buttons
4. **Features Section** — 3 feature cards
5. **Services Section** — Service types
6. **Tracking Widget** — Inline tracking form
7. **Team Section**
8. **Testimonials**
9. **Footer**

### Navbar Active States
`navbar.php` mein `$current_page` variable se active class set hoti hai.

---

## Forms Design Pattern

Sab forms dark theme mein hain:
```css
/* Form container */
background: #161b22;
border: 1px solid #30363d;
border-radius: 12px;
padding: 28px;

/* Input fields */
background: #0d1117;
border: 1px solid #30363d;
color: #e6edf3;
border-radius: 8px;

/* Focus state */
border-color: #FF4800;
box-shadow: 0 0 0 3px rgba(255, 72, 0, 0.15);

/* Submit button */
background: #FF4800;
color: #fff;
border-radius: 8px;
font-weight: 600;
```

---

## Icons

Font Awesome 5 use hota hai:
```html
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
```

Common icons used:
| Icon | Class | Use |
|------|-------|-----|
| Truck | `fa-truck` | Delivery, agent |
| Box | `fa-box` | Courier/parcel |
| Dashboard | `fa-tachometer-alt` | Dashboard |
| Users | `fa-users` | User management |
| Check | `fa-check-circle` | Delivered/success |
| Clock | `fa-clock` | Pending |
| Location | `fa-search-location` | Tracking |
| Bell | `fa-bell` | Notifications |

---

## Responsive Breakpoints

Bootstrap 4 breakpoints use hote hain:
- `xs` — < 576px (mobile)
- `sm` — ≥ 576px
- `md` — ≥ 768px (tablet)
- `lg` — ≥ 992px (desktop)
- `xl` — ≥ 1200px

Sidebar mobile par:
```css
@media (max-width: 768px) {
    .ds-sidebar { transform: translateX(-100%); }
    .ds-sidebar.open { transform: translateX(0); }
    .ds-main { margin-left: 0; }
}
```

---

## Email Templates Design

Emails ka design inline CSS se hota hai (email clients ke liye):
- Background: `#0d1117` (dark)
- Header: `#FF4800` (orange brand bar)
- Card: `#1c2128`
- Text: `#e6edf3`
- Max-width: `480-500px`
- Font: `Poppins, Arial, sans-serif`

---

## Design Kaise Modify Karein

### Brand Color Change karna:
`css/dashboard.css` mein:
```css
:root {
    --primary: #FF4800;  /* Yahan change karo */
}
```

`css/style.css` mein Bootstrap override:
```css
.btn-primary { background-color: #FF4800; border-color: #FF4800; }
.text-primary { color: #FF4800 !important; }
```

### Sidebar Width Change karna:
```css
.ds-sidebar { width: 240px; }  /* Change karo */
.ds-main { margin-left: 240px; }  /* Same value */
```

### New Page Add karna (Design):
1. `includes/header.php` include karo
2. `includes/sidebar.php` include karo
3. `.ds-main > .ds-topbar` structure follow karo
4. `.ds-content` ke andar apna content rakho
5. `includes/footer.php` include karo (public pages ke liye)
