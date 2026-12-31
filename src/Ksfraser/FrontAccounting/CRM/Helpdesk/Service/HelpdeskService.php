<?php

declare(strict_types=1);

namespace Ksfraser\FrontAccounting\CRM\Helpdesk\Service;

use Ksfraser\FrontAccounting\CRM\Helpdesk\DTO\HelpdeskDTO;
use Ksfraser\FrontAccounting\CRM\Helpdesk\Repository\HelpdeskRepository;
use ksfraser\RelatedTo\DTO\RelatedRecordDto;

/**
 * HelpdeskService — DAO-backed service for CRM Helpdesk cases.
 *
 * Helpdesk owns case CRUD + SLA. State transitions are owned by the
 * workflow module (ksf_FA_Workflow) via legs stored in
 * workflow_legs / workflow_leg_actions. Helpdesk does NOT implement
 * its own state machine — it exposes before_<action>/after_<action>
 * hooks so other modules can react to state changes via
 * hook_invoke_all('workflow_traverse_leg', ...).
 *
 * PHP 7.3 compatible.
 *
 * @package Ksfraser\FrontAccounting\CRM\Helpdesk\Service
 * @since   1.0.0
 *
 * @UML Note: APP_TAB_ARCHITECTURE.md §11 (service SRP)
 * @BABOK Related: FR-CRM-005 (helpdesk tickets)
 */
final class HelpdeskService
{
    private $repo;

    public function __construct(?HelpdeskRepository $repo = null)
    {
        $this->repo = $repo ?? new HelpdeskRepository();
    }

    public function resolveById(int $id, ?RelatedRecordDto $dto = null): array
    {
        $row = $this->repo->findById($id);
        if ($row === null) {
            return array('dto' => new RelatedRecordDto('ksf_crm_helpdesk_case', '0', 'ksf_crm_helpdesk_case', '0', null), 'fields' => $this->fieldMap(), 'labels' => $this->labelMap(), 'url' => '#', 'label' => _('Helpdesk Case #') . (string) $id);
        }
        $r = HelpdeskDTO::fromArray($row);
        $dto = $dto ?? new RelatedRecordDto('ksf_crm_helpdesk_case', (string) $r->case_id, 'ksf_crm_helpdesk_case', (string) $r->case_id, null);
        return array(
            'dto' => $dto,
            'fields' => array(
                'case_id' => (string) $r->case_id,
                'title' => $r->title,
                'person_id' => $r->person_name,
                'assigned_to' => $r->assigned_name,
                'priority' => $r->priority,
                'status' => $r->status,
            ),
            'labels' => $this->labelMap(),
            'url' => '/modules/ksf_FA_CRM_Helpdesk/pages/helpdesk_case_form.php?action=edit&case_id=' . $r->case_id,
            'label' => $r->getDisplayLabel(),
        );
    }

    public function listAll(): array
    {
        $rows = $this->repo->findAll();
        $results = array();
        foreach ($rows as $row) {
            $r = HelpdeskDTO::fromArray($row);
            $results[] = array(
                'id' => $r->case_id,
                'dto' => new RelatedRecordDto('ksf_crm_helpdesk_case', (string) $r->case_id, 'ksf_crm_helpdesk_case', (string) $r->case_id, null),
                'fields' => array(
                    'case_id' => (string) $r->case_id,
                    'title' => $r->title,
                    'person_name' => $r->person_name,
                    'assigned_name' => $r->assigned_name,
                    'priority' => $r->priority,
                    'status' => $r->status,
                ),
                'labels' => $this->labelMap(),
                'url' => '/modules/ksf_FA_CRM_Helpdesk/pages/helpdesk_case_form.php?action=edit&case_id=' . $r->case_id,
                'label' => $r->getDisplayLabel(),
            );
        }
        return $results;
    }

    public function insertCase(array $data): int
    {
        return $this->repo->insertCase($data);
    }

    public function updateState(int $caseId, string $status, string $resolvedAt = null): void
    {
        // Helpdesk does NOT own state machine transitions. This method only
        // persists the status change to the DB. Workflow legs (owned by
        # ksf_FA_Workflow) drive state transitions via the
        # workflow_traverse_leg hook.
        $this->repo->updateState($caseId, $status, $resolvedAt);
    }

    public function fieldMap(): array { return $this->labelMap(); }

    public function labelMap(): array
    {
        return array(
            'case_id' => _('Case ID'),
            'title' => _('Title'),
            'person_id' => _('Contact'),
            'assigned_to' => _('Assigned To'),
            'priority' => _('Priority'),
            'status' => _('Status'),
        );
    }

    /**
     * Set SLA due date/time for a case.
     *
     * @param int $caseId
     * @param string $dueAt ISO datetime
     */
    public function setSlaDueAt(int $caseId, string $dueAt): void
    {
        $this->repo->setSlaDueAt($caseId, $dueAt);
    }

    /**
     * Mark SLA breached for overdue cases.
     *
     * @return int Number of cases marked breached
     */
    public function markSlaBreached(): int
    {
        $now = date('Y-m-d H:i:s');
        $breached = $this->repo->findSlaOverdue($now);
        foreach ($breached as $caseId) {
            $this->repo->markSlaBreached((int) $caseId);
        }
        return count($breached);
    }
}
