<?php

namespace Tests\Unit;

use App\Enums\AccountStatus;
use App\Enums\ContactType;
use App\Enums\FollowUpChannel;
use App\Enums\LifecycleStatus;
use App\Enums\PipelineStatus;
use App\Enums\Priority;
use App\Enums\Role;
use App\Models\Contact;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EnumsTest extends TestCase
{
    public function test_konstanta_model_selalu_sinkron_dengan_enum(): void
    {
        $this->assertSame(PipelineStatus::values(), Lead::STAGES);
        $this->assertSame(Priority::values(), Lead::PRIORITIES);
        $this->assertSame(ContactType::values(), Contact::TYPES);
        $this->assertSame(LifecycleStatus::values(), Contact::LIFECYCLES);
        $this->assertSame(FollowUpChannel::values(), FollowUp::CHANNELS);
        $this->assertSame(Role::values(), User::ROLES);
        $this->assertSame(AccountStatus::values(), User::STATUSES);
    }

    #[DataProvider('stages')]
    public function test_hanya_tiga_tahap_pertama_yang_aktif(PipelineStatus $stage, bool $active): void
    {
        $this->assertSame($active, $stage->isActive());
    }

    /** @return array<string, array{PipelineStatus, bool}> */
    public static function stages(): array
    {
        return [
            'new' => [PipelineStatus::New, true],
            'contacted' => [PipelineStatus::Contacted, true],
            'qualified' => [PipelineStatus::Qualified, true],
            'won' => [PipelineStatus::Won, false],
            'lost' => [PipelineStatus::Lost, false],
        ];
    }

    public function test_aktif_pada_enum_sama_dengan_konstanta_lead(): void
    {
        $active = array_map(
            fn (PipelineStatus $s) => $s->value,
            array_filter(PipelineStatus::cases(), fn (PipelineStatus $s) => $s->isActive()),
        );

        $this->assertSame(array_values($active), Lead::ACTIVE_STAGES);
    }
}
