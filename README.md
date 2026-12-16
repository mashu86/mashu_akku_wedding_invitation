# Wedding invitation site

PHP + MySQL site. The repository includes the current database export in `wedding_invitation.sql` and the site's files, including assets and uploaded media.

## Move to another XAMPP site

1. Extract this folder into `xampp/htdocs/`.
2. In phpMyAdmin, create a database named `wedding_invitation`, select it, then import `wedding_invitation.sql`.
3. On live hosting, copy `config.live.example.php` to `config.live.php` and fill in the database details and admin password. XAMPP needs no change.
4. Make sure PHP can write to the `uploads/` folder.
5. Open the site URL. The admin page is at `/admin/`.

The SQL export contains the database content as it was when it was exported. The admin password is not included. Uploaded photos and music are included separately in `uploads/`.
