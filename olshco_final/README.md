# 🎓 OLSHCO Marketing Tracker System v2
## Full-Stack PHP (PDO) + MySQL + Tailwind CSS

---

## 📁 Project Structure
```
olshco_v2/
├── index.php           ← Main SPA (all pages)
├── database.sql        ← Schema + Real school data from Table 10
├── uploads/            ← Profile picture uploads (auto-created)
├── includes/
│   └── config.php      ← PDO config + helper functions
└── api/
    ├── auth.php        ← Login, Register, Logout, Profile, Password, Avatar
    ├── schools.php     ← CRUD + CSV Export + Stats (per-course columns)
    └── data.php        ← Announcements, Notifications, Logs, Users, Reports
```

---

## ⚙️ XAMPP Setup

### Step 1: Copy Files
```
C:\xampp\htdocs\olshco_v2\
```

### Step 2: Run Database
1. Start XAMPP → Apache + MySQL
2. Open http://localhost/phpmyadmin
3. Click **SQL** tab → paste `database.sql` → **Go**

### Step 3: Adjust Config (if needed)
Edit `includes/config.php`:
```php
define('DB_PASS', '');  // change if your MySQL has a password
```

### Step 4: Visit the App
http://localhost/olshco_v2/

---

## 🔐 Login Credentials

| Role  | Email              | Password |
|-------|--------------------|----------|
| Admin | admin@olshco.edu   | password |
| Staff | staff@olshco.edu   | password |
| Staff | maria@olshco.edu   | password |

---

## 📊 Real Data Imported

Schools from **Table 10** (as photographed):
- 22 schools including OLSHCO totals
- Per-course columns: BSIT, BSCRIM, BSHM, BSEDUC, BSOAD
- Grand totals: BSIT=222, BSCRIM=184, BSHM=265, BSEDUC=265, BSOAD=63, Total=999

---

## ✨ All Features

### 👤 User Side
- ✅ **Notification System** — Bell icon, unread badge, mark all read, clear
- ✅ **Activity History** — Personal log of all your actions with timestamps + IP
- ✅ **Filter & Sort Records** — Search, Year filter, Status filter, column sorting
- ✅ **Profile Picture Upload** — Click avatar to upload (max 2MB, stored in /uploads)
- ✅ **Change Password** — Secure current→new→confirm flow
- ✅ **User Settings Page** — Toast toggle, compact view preferences
- ✅ **Download / Export** — CSV export + Print-friendly report window

### 🛡️ Admin Side
- ✅ **Admin Reports Page** — Stats cards, course progress bars, top schools
- ✅ **System Activity Logs** — Timeline with module filter (auth/schools/etc)
- ✅ **User Role Management** — Change roles, delete users, user cards grid
- ✅ **Analytics Dashboard** — Bar/Donut/Line chart (switchable), stat cards
- ✅ **Bulk Data Management** — Checkboxes, select all, delete selected
- ✅ **Announcement Panel** — Post with Normal/High/Urgent priority, notify all users

### 🎨 Design
- Maroon (#800000) primary theme
- Inter font + Lucide icons
- Glassmorphism login card
- Custom reCAPTCHA (1.5s animation)
- Toast notifications (top-right)
- Responsive with hamburger menu
- Animated fade-in transitions
- Per-course enrollment columns with totals row

---

## 🔌 Optional: Live Weather API
Replace mock data in `loadWeather()` function with:
```js
const r = await fetch(`https://api.openweathermap.org/data/2.5/weather?q=Laguna,PH&appid=YOUR_KEY&units=metric`);
```
Free key at: https://openweathermap.org/api
