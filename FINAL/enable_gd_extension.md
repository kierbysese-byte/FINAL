# Enable GD Extension in XAMPP

The profile picture functionality requires the GD extension to be enabled in PHP. Here's how to enable it:

## Method 1: Edit php.ini file

1. **Open XAMPP Control Panel**
2. **Click "Config" next to Apache**
3. **Select "PHP (php.ini)"**
4. **Find the line with `;extension=gd`** (it has a semicolon at the beginning)
5. **Remove the semicolon** to uncomment it: `extension=gd`
6. **Save the file**
7. **Restart Apache** in XAMPP Control Panel

## Method 2: Alternative php.ini location

If the above doesn't work, try:

1. **Navigate to:** `C:\xampp\php\php.ini`
2. **Open the file in a text editor**
3. **Find:** `;extension=gd`
4. **Change to:** `extension=gd`
5. **Save and restart Apache**

## Method 3: Check current extensions

Create a PHP file with this content to check what extensions are loaded:

```php
<?php
phpinfo();
?>
```

Look for the "gd" section in the output.

## Verify GD is working

After enabling GD, you can test it by visiting:
`http://localhost/IT ELECT 3/Bookease/test_gd.php`

## Fallback Solution

If you can't enable GD extension, the profile picture functionality will still work but without image processing (resizing, optimization). Images will be uploaded as-is.

## Common Issues

- **Make sure to restart Apache** after editing php.ini
- **Check for typos** in the php.ini file
- **Ensure the line is uncommented** (no semicolon at the beginning)
- **Some XAMPP versions** may have the extension already enabled

## Alternative: Use ImageMagick

If GD doesn't work, you can install ImageMagick extension instead, but GD is simpler and more common.
