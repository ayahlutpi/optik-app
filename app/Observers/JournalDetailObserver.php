<?php

namespace App\Observers;

use App\Models\JournalDetail;
use App\Models\Journal;

class JournalDetailObserver
{
    public function saved(JournalDetail $detail): void
    {
        $this->updateJournalTotals($detail->journal_id);
    }

    public function deleted(JournalDetail $detail): void
    {
        $this->updateJournalTotals($detail->journal_id);
    }

    private function updateJournalTotals($journalId)
    {
        if ($journalId) {
            $totalDebit = JournalDetail::where('journal_id', $journalId)->sum('debit');
            $totalCredit = JournalDetail::where('journal_id', $journalId)->sum('credit');
            
            Journal::where('id', $journalId)->update([
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit
            ]);
        }
    }
}