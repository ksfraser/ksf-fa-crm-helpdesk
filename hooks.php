<?php
declare(strict_types=1);
require_once __DIR__ . '/ComposerDependencies.php';
\ksfraser\FrontAccounting\Common\Utils\ComposerDependencies::ensure(__DIR__);
$autoload_path = dirname(__FILE__) . '/vendor/autoload.php';
if (file_exists($autoload_path)) { require_once $autoload_path; }
require_once __DIR__ . '/includes/common.inc';
require_once __DIR__ . '/includes/events.inc';
use ksfraser\RelatedTo\DTO\RelatedRecordDto;
use ksfraser\FrontAccounting\Common\Traits\WorkflowHooksTrait;
if (!defined('SS_KSF_CRM')) {
    define('SS_KSF_CRM', 114 << 8);
}
if (!defined('SA_KSF_CRM_HELPDESK_VIEW')) {
    define('SA_KSF_CRM_HELPDESK_VIEW', SS_KSF_CRM | 42);
    define('SA_KSF_CRM_HELPDESK_MANAGE', SS_KSF_CRM | 43);
    define('SA_KSF_CRM_HELPDESK_ADMIN', SS_KSF_CRM | 44);
}
class hooks_ksf_FA_CRM_Helpdesk extends hooks {
    use WorkflowHooksTrait;
    const RESPONDERS = array('RELATED_TO_FIELDS', 'HELPDESK_RESOLVE', 'HELPDESK_FIELDS', 'HELPDESK_LIST', 'authorize', 'helpdesk_before_save', 'helpdesk_after_save', 'helpdesk_before_delete', 'helpdesk_after_delete', 'helpdesk_before_resolve', 'helpdesk_after_resolve', 'helpdesk_before_reopen', 'helpdesk_after_reopen');
    var $module_name = 'ksf_FA_CRM_Helpdesk';
    var $version = '1.0.0';
    function __construct() {
        parent::__construct();
        $this->registerWorkflowType('helpdesk', 'ksf_fa_crm_helpdesk');
    }
    function install_tabs($app) { }
    function install_options($app) { }
    function install_access() {
        $security_sections[SS_KSF_CRM] = _("CRM Management");
        $security_areas['SA_KSF_CRM_HELPDESK_VIEW'] = array(SA_KSF_CRM_HELPDESK_VIEW, _("View helpdesk cases"));
        $security_areas['SA_KSF_CRM_HELPDESK_MANAGE'] = array(SA_KSF_CRM_HELPDESK_MANAGE, _("Manage helpdesk cases"));
        $security_areas['SA_KSF_CRM_HELPDESK_ADMIN'] = array(SA_KSF_CRM_HELPDESK_ADMIN, _("Administer helpdesk"));
        return array($security_areas, $security_sections);
    }
    function activate_extension($company, $check_only = true) {
        if ($check_only) { return true; }
        \ksfraser\FrontAccounting\Common\Utils\ComposerDependencies::ensure(__DIR__);
        $this->update_databases($company, array(
            '0_ksf_crm_helpdesk_cases.sql' => array('ksf_crm_helpdesk_cases'),
        ), false);
        return true;
    }
    private function ensure_composer_dependencies() {
        \ksfraser\FrontAccounting\Common\Utils\ComposerDependencies::ensure(__DIR__);
    }
    public function getModuleConstants(&$data, $opts = null) {
        $data['constants'] = array(
            'SS_KSF_CRM' => SS_KSF_CRM,
            'SA_KSF_CRM_HELPDESK_VIEW' => SA_KSF_CRM_HELPDESK_VIEW,
            'SA_KSF_CRM_HELPDESK_MANAGE' => SA_KSF_CRM_HELPDESK_MANAGE,
            'SA_KSF_CRM_HELPDESK_ADMIN' => SA_KSF_CRM_HELPDESK_ADMIN,
        );
        return true;
    }
    public function getModuleCapabilities(&$data, $opts = null) {
        $data['capabilities'] = self::RESPONDERS;
        return true;
    }
    public function hasCapability(&$data, $opts) {
        $capability = is_array($opts) && isset($opts['capability']) ? $opts['capability'] : null;
        if ($capability === null && isset($data['capability'])) { $capability = $data['capability']; }
        $data['has_capability'] = in_array($capability, self::RESPONDERS, true);
        return $data['has_capability'];
    }
    public function respondToCapabilityRequest(&$data, $opts = null) {
        $request = is_array($opts) && isset($opts['request']) ? $opts['request'] : (isset($data['request']) ? $data['request'] : 'capabilities');
        $data['request'] = $request;
        $data['module'] = $this->module_name;
        if (strpos($request, 'has:') === 0) { return $this->hasCapability($data, array('capability' => substr($request, 4))); }
        switch ($request) {
            case 'capabilities': return $this->getModuleCapabilities($data, $opts);
            case 'constants': return $this->getModuleConstants($data, $opts);
            default: $data['error'] = 'Unknown request type: ' . $request; return null;
        }
    }
    public function RELATED_TO_FIELDS(&$data, $opts = null) {
        if (!isset($data['module']) || !is_string($data['module'])) { $data['error'] = 'RELATED_TO_FIELDS requires data[module]'; return null; }
        if (!isset($data['type']) || !is_string($data['type'])) { $data['error'] = 'RELATED_TO_FIELDS requires data[type]'; return null; }
        if ($data['type'] !== 'ksf_crm_helpdesk_case') { return null; }
        if (!isset($data['fields']) || !is_array($data['fields'])) { $data['fields'] = array(); }
        $data['fields'] = array_merge($data['fields'], array(
            'case_id' => _('Case ID'),
            'title' => _('Title'),
            'person_id' => _('Contact'),
            'assigned_to' => _('Assigned To'),
            'priority' => _('Priority'),
            'status' => _('Status'),
        ));
        return null;
    }
    public function HELPDESK_RESOLVE(&$data, $opts = null) {
        if (!isset($data['case_id']) || !is_numeric($data['case_id'])) { $data['error'] = 'HELPDESK_RESOLVE requires data[case_id]'; return null; }
        if (!isset($data['dto']) || !$data['dto'] instanceof RelatedRecordDto) { $data['error'] = 'HELPDESK_RESOLVE requires data[dto] as RelatedRecordDto'; return null; }
        $service = new \Ksfraser\FrontAccounting\CRM\Helpdesk\Service\HelpdeskService();
        $data['result'] = $service->resolveById((int) $data['case_id'], $data['dto']);
        return null;
    }
    public function HELPDESK_FIELDS(&$data, $opts = null) {
        $data['fields'] = array(
            'case_id' => _('Case ID'),
            'title' => _('Title'),
            'person_id' => _('Contact'),
            'assigned_to' => _('Assigned To'),
            'priority' => _('Priority'),
            'status' => _('Status'),
        );
        return null;
    }
    public function HELPDESK_LIST(&$data, $opts = null) {
        $service = new \Ksfraser\FrontAccounting\CRM\Helpdesk\Service\HelpdeskService();
        $data['result'] = $service->listAll();
        return null;
    }
    public function authorize(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'helpdesk') {
            return null;
        }
        if (!isset($data['action'])) {
            return null;
        }
        $userId = isset($data['user_id']) ? (int) $data['user_id'] : 0;
        $action = (string) $data['action'];
        $resId  = isset($data['resource_id']) ? (int) $data['resource_id'] : null;
        if ($userId <= 0) {
            return null;
        }
        $this->logRbacCheck($userId, $action, 'helpdesk', $resId);
        if ($action === 'create') {
            return $this->userHasArea('SA_KSF_CRM_HELPDESK_MANAGE');
        }
        if ($resId !== null) {
            return $this->checkRecordAccess($userId, $action, $resId);
        }
        if ($action === 'view' || $action === 'list') {
            return $this->userHasArea('SA_KSF_CRM_HELPDESK_VIEW');
        }
        if ($action === 'edit') {
            return $this->userHasArea('SA_KSF_CRM_HELPDESK_MANAGE');
        }
        if ($action === 'delete') {
            return $this->userHasArea('SA_KSF_CRM_HELPDESK_ADMIN');
        }
        return null;
    }
    private function checkRecordAccess(int $userId, string $action, int $recordId) {
        global $db;
        if (!$db) {
            return null;
        }
        if ($action === 'delete') {
            return $this->userHasArea('SA_KSF_CRM_HELPDESK_ADMIN');
        }
        $row = db_fetch_assoc(db_query(
            "SELECT owned_by_person_id FROM " . TB_PREF . "ksf_crm_helpdesk_cases
             WHERE id = " . (int)$recordId,
            'Cannot read helpdesk case'
        ));
        if (!$row) {
            if ($action === 'delete') {
                return $this->userHasArea('SA_KSF_CRM_HELPDESK_ADMIN');
            }
            return $this->userHasArea('SA_KSF_CRM_HELPDESK_VIEW');
        }
        $ownerPersonId = $row['owned_by_person_id'] ?? null;
        if ($ownerPersonId && $ownerPersonId === $userId) {
            if ($action === 'view' || $action === 'edit') {
                return $this->userHasArea('SA_KSF_CRM_HELPDESK_VIEW') ||
                       $this->userHasArea('SA_KSF_CRM_HELPDESK_MANAGE');
            }
        }
        if ($action === 'view') {
            return $this->userHasArea('SA_KSF_CRM_HELPDESK_VIEW');
        }
        if ($action === 'edit') {
            return $this->userHasArea('SA_KSF_CRM_HELPDESK_MANAGE');
        }
        return null;
    }
    private function userHasArea(string $area): bool {
        return function_exists('can_access') && can_access($area);
    }
    private function logRbacCheck(int $userId, string $action, string $module, ?int $recordId) {
        $payload = array(
            'module'   => $this->module_name,
            'level'    => 'info',
            'message'  => 'RBAC check: ' . $action . ' on ' . $module . ' for user ' . $userId,
            'context'  => array(
                'action'      => $action,
                'module'      => $module,
                'record_id'   => $recordId,
                'user_id'     => $userId,
            ),
            'user_id'  => $userId,
        );
        if (function_exists('hook_invoke_all')) {
            hook_invoke_all('ksf_log', $payload);
        }
    }
    public function helpdesk_before_save(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'helpdesk') {
            return null;
        }
        $payload = $data;
        $this->fireWorkflowHook('helpdesk', 'before_save', $payload);
        $this->logHelpdeskAction('helpdesk_before_save', $data);
        return null;
    }
    public function helpdesk_after_save(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'helpdesk') {
            return null;
        }
        $payload = $data;
        $this->fireWorkflowHook('helpdesk', 'after_save', $payload);
        $this->logHelpdeskAction('helpdesk_after_save', $data);
        return null;
    }
    public function helpdesk_before_delete(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'helpdesk') {
            return null;
        }
        $this->fireWorkflowHook('helpdesk', 'before_delete', $data);
        $this->logHelpdeskAction('helpdesk_before_delete', $data);
        return null;
    }
    public function helpdesk_after_delete(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'helpdesk') {
            return null;
        }
        $this->fireWorkflowHook('helpdesk', 'after_delete', $data);
        $this->logHelpdeskAction('helpdesk_after_delete', $data);
        return null;
    }
    public function helpdesk_before_resolve(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'helpdesk') {
            return null;
        }
        $this->fireWorkflowHook('helpdesk', 'before_resolve', $data);
        $this->logHelpdeskAction('helpdesk_before_resolve', $data);
        return null;
    }
    public function helpdesk_after_resolve(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'helpdesk') {
            return null;
        }
        $this->fireWorkflowHook('helpdesk', 'after_resolve', $data);
        $this->logHelpdeskAction('helpdesk_after_resolve', $data);
        return null;
    }
    public function helpdesk_before_reopen(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'helpdesk') {
            return null;
        }
        $this->fireWorkflowHook('helpdesk', 'before_reopen', $data);
        $this->logHelpdeskAction('helpdesk_before_reopen', $data);
        return null;
    }
    public function helpdesk_after_reopen(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'helpdesk') {
            return null;
        }
        $this->fireWorkflowHook('helpdesk', 'after_reopen', $data);
        $this->logHelpdeskAction('helpdesk_after_reopen', $data);
        return null;
    }
    private function logHelpdeskAction(string $action, array $data) {
        $payload = array(
            'module'   => $this->module_name,
            'level'    => 'info',
            'message'  => 'Helpdesk action: ' . $action,
            'context'  => $data,
            'user_id'  => isset($data['user_id']) ? (int) $data['user_id'] : 0,
        );
        if (function_exists('hook_invoke_all')) {
            hook_invoke_all('ksf_log', $payload);
        }
    }
}
