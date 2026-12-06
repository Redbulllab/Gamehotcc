<?php

namespace App\Services\Games;

use RuntimeException;

/** ZIP game không hợp lệ – thông điệp hiển thị trực tiếp cho admin */
class InvalidGamePackageException extends RuntimeException {}
