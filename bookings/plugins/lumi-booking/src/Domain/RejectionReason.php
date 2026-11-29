<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

enum RejectionReason: string
{
    case StaffDoesNotPerformService = 'staff_does_not_perform_service';
    case NotOnGrid = 'not_on_grid';
    case NotAvailable = 'not_available';
}
