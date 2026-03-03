<?php
define('APP_NAME', 'LenDen');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/mfi-system');

define('DEFAULT_PAGE_SIZE', 10);
define('DATE_FORMAT', 'Y-m-d');
define('DATETIME_FORMAT', 'Y-m-d H:i:s');
define('DISPLAY_DATE_FORMAT', 'd M Y');

define('LOAN_STATUS_PENDING', 'pending');
define('LOAN_STATUS_APPROVED', 'approved');
define('LOAN_STATUS_REJECTED', 'rejected');
define('LOAN_STATUS_DISBURSED', 'disbursed');
define('LOAN_STATUS_COMPLETED', 'completed');
define('LOAN_STATUS_DEFAULTED', 'defaulted');

define('PAYMENT_STATUS_PENDING', 'pending');
define('PAYMENT_STATUS_COMPLETED', 'completed');
define('PAYMENT_STATUS_FAILED', 'failed');

define('ROLE_ADMIN', 'admin');
define('ROLE_MANAGER', 'manager');
define('ROLE_CLERK', 'clerk');

define('DEFAULT_INTEREST_RATE', 10);
define('MIN_LOAN_AMOUNT', 1000);
define('MAX_LOAN_AMOUNT', 1000000);

define('UPLOAD_MAX_SIZE', 5242880);
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'pdf']);
