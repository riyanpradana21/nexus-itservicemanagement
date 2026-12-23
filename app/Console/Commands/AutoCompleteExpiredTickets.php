<?php

namespace App\Console\Commands;

use App\Services\TicketService;
use Illuminate\Console\Command;

class AutoCompleteExpiredTickets extends Command
{
    protected $signature = 'nexus:auto-complete-tickets';

    protected $description = 'Automatically complete IN_REVIEW tickets whose 24-hour review deadline has expired without reporter objection.';

    public function handle(TicketService $ticketService): int
    {
        $count = $ticketService->autoCompleteExpiredReviews();
        $this->info("Auto-completed {$count} expired IN_REVIEW ticket(s).");

        return self::SUCCESS;
    }
}
