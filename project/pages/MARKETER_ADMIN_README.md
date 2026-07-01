# Marketer Management - Admin Panel Integration

## Access
**URL:** `https://mubbi.com.ng/project/pages/marketer-management.php`

Log in with your existing admin credentials to access the marketer management section.

## Features Integrated

### 1. **Marketer Management** (`marketer-management.php`)
- ✅ View all marketers with statistics
- ✅ Create new marketer accounts
- ✅ See total marketers and referrals at a glance
- ✅ View marketer status (Active/Inactive)
- ✅ Access detailed marketer profiles

### 2. **Marketer Details** (`marketer-details.php`)
- ✅ Comprehensive marketer profile view
- ✅ Statistics dashboard:
  - Total merchants referred
  - Total businesses created
  - Total products added
- ✅ Complete referral list with merchant details
- ✅ Personal information display
- ✅ Account status tracking

## How to Use

### Creating a New Marketer

1. Navigate to **Marketers** from the admin sidebar
2. Fill in the "Create New Marketer" form:
   - **First Name** - Marketer's first name
   - **Last Name** - Marketer's last name
   - **Email** - Login email (must be unique)
   - **Phone** - Contact number (11 digits)
   - **Password** - Login password (min 6 characters)
   - **Referral Code** - Unique code (e.g., "MUBBI2024")
3. Click "Create Marketer"
4. Share the email and password with the marketer

### Viewing Marketer Details

1. In the marketers list, click "View" next to any marketer
2. See comprehensive statistics and referral data
3. Track all merchants and businesses created by this marketer

### Marketer Login Credentials

After creating a marketer:
- **App:** MubbiMarketer Android App
- **Email:** The email you set
- **Password:** The password you set

## Database Tables

The following tables are used:

### `tbl_marketer`
Stores marketer account information and referral codes.

### `tbl_marketer_referrals`
Tracks all merchants and businesses created by each marketer.

### Run Database Setup

If you haven't run the database schema yet:

```sql
-- Location: c:\wamp64\www\mubbi\android-marketer\database_schema.sql
-- Run this file in your MySQL database
```

## Navigation

Add to your admin sidebar for easy access:

```php
<li>
    <a href="marketer-management.php">
        <i class="fa fa-users"></i>
        <span>Marketers</span>
    </a>
</li>
```

## Security Notes

1. ✅ Uses existing admin authentication
2. ✅ All inputs are sanitized with `XSS()` method
3. ✅ Password are hashed with `password_hash()`
4. ✅ SQL injection protected with prepared statements
5. ✅ Email and phone validation

## Referral Tracking

When a marketer creates:
- **Merchant Account** → Automatically tracked in `tbl_marketer_referrals`
- **Business** → Linked to marketer via the merchant relationship
- **Products** → Tracked through merchant ownership

## Statistics Available

### System-Wide
- Total marketers in the system
- Total referrals across all marketers

### Per Marketer
- Total merchants referred
- Total businesses created by referred merchants
- Total products added by referred merchants
- Detailed referral list with dates

## Troubleshooting

**Can't see marketer menu?**
- Ensure you're logged into the admin panel
- Check that the files are in `/project/pages/` directory

**Database errors?**
- Run the database schema: `android-marketer/database_schema.sql`
- Verify `tbl_marketer` and `tbl_marketer_referrals` tables exist

**Referral code already exists?**
- Each referral code must be unique
- Try a different code (e.g., add year or initials)

## Integration Points

The marketer system integrates with:

1. **User System** (`tbl_user`) - Marketer accounts are users with `acc_type='marketer'`
2. **Merchant System** - Tracks which marketer created each merchant
3. **Business System** - Links businesses to marketers via merchants
4. **Product System** - Statistics aggregation

## API Endpoints

Marketers use these mobile app endpoints:
- `/android-marketer/auth.php` - Authentication
- `/android-marketer/merchant-management.php` - Merchant operations
- `/android-marketer/business-management.php` - Business operations
- `/android-marketer/shop-management.php` - Shop operations
- `/android-marketer/product-management.php` - Product operations
- `/android-marketer/stats.php` - Statistics

## Best Practices

1. **Referral Codes:** Use descriptive codes (e.g., "JOHN2024", "MUBBI-WEST")
2. **Passwords:** Use strong passwords for marketer accounts
3. **Tracking:** Regularly review marketer performance in details page
4. **Communication:** Share login credentials securely with marketers

## Support

For issues or enhancements:
1. Check database schema is properly installed
2. Verify admin authentication is working
3. Review PHP error logs
4. Test marketer login in mobile app

---

**Created:** October 14, 2025  
**Integration:** Existing Mubbi Admin Panel  
**Version:** 1.0

