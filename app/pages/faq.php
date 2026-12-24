<?php

/**
 * Page "faq" (Rev. 83 S18): public FAQ / knowledge base (active WikiArtikel).
 * Delegates to controller + view.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/faq.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/faq.php';
}
