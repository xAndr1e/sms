<?php
/**
 * Admin login for the clinic system.
 *
 * Only this account can create / pin / archive announcements.
 * Staff, nurses, and doctors cannot use it unless you give them these credentials.
 *
 * Username: clinicmj
 *
 * To set a new password, run this on your computer / server terminal:
 *     php -r 'echo password_hash("YOUR_NEW_PASSWORD", PASSWORD_DEFAULT), "\n";'
 * then paste the result into 'password_hash' below.
 * Never store the plain password in this file.
 */
return [
    'username'      => 'clinicmj',
    'display_name'  => 'Clinic Admin',
    'password_hash' => '$2y$10$xez.DUBm/CBB6ktj87qVmeC4W2qEKbQgMp.RGHfR.6uNcEgqrpvPO',
];