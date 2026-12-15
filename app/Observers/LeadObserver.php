<?php

namespace App\Observers;

use App\Enums\LifecycleStatus;
use App\Enums\PipelineStatus;
use App\Models\Contact;
use App\Models\Lead;

/**
 * Konversi otomatis (Slide 3 dan Slide Alur Data langkah 4):
 * lead berstatus Won membuat contacts.lifecycle_status menjadi Customer.
 *
 * Observer berjalan sinkron di dalam DB::transaction milik LeadPipelineService,
 * sehingga perubahan lead dan kontak berhasil atau gagal bersama. Observer tidak
 * terpicu oleh update massal lewat query builder (Lead::query()->update()).
 */
class LeadObserver
{
    /** Lead langsung dibuat dengan status Won. */
    public function created(Lead $lead): void
    {
        if ($lead->pipeline_status === PipelineStatus::Won->value) {
            $this->setLifecycle($lead->contact_id, LifecycleStatus::Customer);
        }
    }

    /** Status atau customer berubah: sinkronkan customer baru dan, bila perlu, customer lama. */
    public function updated(Lead $lead): void
    {
        if (! $lead->wasChanged(['pipeline_status', 'contact_id'])) {
            return;
        }

        $wasWon = $lead->getOriginal('pipeline_status') === PipelineStatus::Won->value;
        $isWon = $lead->pipeline_status === PipelineStatus::Won->value;

        if ($isWon) {
            $this->setLifecycle($lead->contact_id, LifecycleStatus::Customer);
        }

        if ($wasWon && (! $isWon || $lead->wasChanged('contact_id'))) {
            $this->syncAfterLeavingWon((int) $lead->getOriginal('contact_id'), $lead);
        }
    }

    /** Lead Won dihapus: kontak kembali Prospect bila tidak ada lead Won lain. */
    public function deleted(Lead $lead): void
    {
        if ($lead->pipeline_status === PipelineStatus::Won->value) {
            $this->syncAfterLeavingWon($lead->contact_id, $lead);
        }
    }

    /** Kontak tetap Customer selama masih punya minimal satu lead Won lain. */
    private function syncAfterLeavingWon(int $contactId, Lead $except): void
    {
        $hasWon = Lead::query()
            ->where('contact_id', $contactId)
            ->where('pipeline_status', PipelineStatus::Won->value)
            ->whereKeyNot($except->getKey())
            ->exists();

        $this->setLifecycle($contactId, $hasWon ? LifecycleStatus::Customer : LifecycleStatus::Prospect);
    }

    private function setLifecycle(int $contactId, LifecycleStatus $status): void
    {
        Contact::query()->whereKey($contactId)->update(['lifecycle_status' => $status->value]);
    }
}
