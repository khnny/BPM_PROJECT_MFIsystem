<?php
/**
 * Run from command line: php generate_hash.php
 * Output: bcrypt hash for the password below (use in DB or schema).
 */
echo password_hash('admin123', PASSWORD_BCRYPT);
