<?php

declare(strict_types=1);

namespace Ptah\Exceptions;

use RuntimeException;

/**
 * The configured PDF driver cannot run: its package is not installed.
 * The message is already translated and says how to fix it.
 */
final class PdfDriverUnavailableException extends RuntimeException {}
