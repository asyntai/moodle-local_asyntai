<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Asyntai management page.
 *
 * @package     local_asyntai
 * @copyright   2025 Asyntai <hello@asyntai.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

require_login();

$context = context_system::instance();
require_capability('local/asyntai:manage', $context);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/asyntai/manage.php'));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('pluginname', 'local_asyntai'));
$PAGE->set_heading(get_string('pluginname', 'local_asyntai'));

$reset = optional_param('reset', 0, PARAM_INT);
if ($reset && confirm_sesskey()) {
    // Take back the read key before forgetting the connection, so no live
    // token is left behind on a site that is no longer connected.
    \local_asyntai\sync::revoke_tokens();
    set_config('site_id', '', 'local_asyntai');
    set_config('script_url', '', 'local_asyntai');
    set_config('account_email', '', 'local_asyntai');
    set_config('syncenabled', 0, 'local_asyntai');
    set_config('pushtoken', '', 'local_asyntai');
    set_config('pushedat', 0, 'local_asyntai');
    set_config('pushmode', 0, 'local_asyntai');
    redirect(new moodle_url('/local/asyntai/manage.php'));
}

$pushnow = optional_param('pushnow', 0, PARAM_INT);
if ($pushnow && confirm_sesskey()) {
    core_php_time_limit::raise(600);
    list($result, $count) = \local_asyntai\sync::push_content();
    $messages = array(
        'done' => array('pushdone', \core\output\notification::NOTIFY_SUCCESS),
        'notclaimed' => array('pushnotclaimed', \core\output\notification::NOTIFY_ERROR),
        'notlocal' => array('pushnotlocal', \core\output\notification::NOTIFY_WARNING),
        'failed' => array('pushfailed', \core\output\notification::NOTIFY_ERROR),
    );
    list($key, $type) = $messages[$result];
    redirect(new moodle_url('/local/asyntai/manage.php'),
        get_string($key, 'local_asyntai', $count), null, $type);
}

$savedisplay = optional_param('savedisplay', 0, PARAM_INT);
if ($savedisplay && confirm_sesskey()) {
    $hidequiz = (bool) optional_param('hidequiz', 0, PARAM_INT);
    set_config('showinquiz', $hidequiz ? 0 : 1, 'local_asyntai');
    $hideassign = (bool) optional_param('hideassign', 0, PARAM_INT);
    set_config('hideinassign', $hideassign ? 1 : 0, 'local_asyntai');
    $onlyloggedin = (bool) optional_param('onlyloggedin', 0, PARAM_INT);
    set_config('onlyloggedin', $onlyloggedin ? 1 : 0, 'local_asyntai');
    $hideadmin = (bool) optional_param('hideadmin', 0, PARAM_INT);
    set_config('showinadmin', $hideadmin ? 0 : 1, 'local_asyntai');
    $hidestaff = (bool) optional_param('hidestaff', 0, PARAM_INT);
    set_config('hidestaff', $hidestaff ? 1 : 0, 'local_asyntai');
    $limitcourses = (bool) optional_param('limitcourses', 0, PARAM_INT);
    set_config('limitcourses', $limitcourses ? 1 : 0, 'local_asyntai');
    $showcourses = optional_param_array('showcourses', array(), PARAM_INT);
    set_config('showcourses', implode(',', array_unique($showcourses)), 'local_asyntai');
    $showcategories = optional_param_array('showcategories', array(), PARAM_INT);
    set_config('showcategories', implode(',', array_unique($showcategories)), 'local_asyntai');
    redirect(new moodle_url('/local/asyntai/manage.php'),
        get_string('displaysaved', 'local_asyntai'));
}

$savesync = optional_param('savesync', 0, PARAM_INT);
if ($savesync && confirm_sesskey()) {
    $enabled = (bool) optional_param('syncenabled', 0, PARAM_INT);
    $courseids = optional_param_array('courses', array(), PARAM_INT);
    $types = optional_param_array('types', array(), PARAM_PLUGIN);
    \local_asyntai\sync::save_selection($enabled, $courseids, $types);

    if (!$enabled) {
        redirect(new moodle_url('/local/asyntai/manage.php'),
            get_string('syncsaved', 'local_asyntai'));
    }

    // Asyntai cannot read a site on a local address, so such a site uploads
    // its course material itself. If Asyntai refuses that, the normal read
    // key below is the fallback.
    if (\local_asyntai\sync::is_local_site()) {
        $state = 'mdl_' . random_string(24);
        if (\local_asyntai\sync::stage_push($state)) {
            set_config('syncstate', $state, 'local_asyntai');
            set_config('pushmode', 1, 'local_asyntai');
            redirect(new moodle_url('/local/asyntai/manage.php', array('claim' => 1)),
                get_string('syncsaved', 'local_asyntai'));
        }
    }
    set_config('pushmode', 0, 'local_asyntai');

    // Web services stay off until the administrator actually asks for content
    // sync. Nothing is switched on behind their back, and nothing here runs
    // on install or upgrade.
    \local_asyntai\sync::enable_webservices();

    $token = \local_asyntai\sync::issue_token();
    if ($token === '') {
        redirect(new moodle_url('/local/asyntai/manage.php'),
            get_string('synctokenfailed', 'local_asyntai'), null,
            \core\output\notification::NOTIFY_ERROR);
    }

    // Park the token at Asyntai under a one-time state. It is attached to
    // nobody until the administrator claims it while signed in, which is what
    // stops a stranger pointing their own Moodle at this account.
    $state = 'mdl_' . random_string(24);
    if (!\local_asyntai\sync::stage_token($state, $token)) {
        // The token is real and this site keeps it, but Asyntai never got it.
        // Take it back rather than leave a live key nobody is using.
        \local_asyntai\sync::revoke_tokens();
        redirect(new moodle_url('/local/asyntai/manage.php'),
            get_string('syncstagefailed', 'local_asyntai'), null,
            \core\output\notification::NOTIFY_ERROR);
    }

    set_config('syncstate', $state, 'local_asyntai');
    redirect(new moodle_url('/local/asyntai/manage.php', array('claim' => 1)),
        get_string('syncsaved', 'local_asyntai'));
}

$siteid = (string) get_config('local_asyntai', 'site_id');
$accountemail = (string) get_config('local_asyntai', 'account_email');
$isconnected = $siteid !== '';

$selectedcourses = \local_asyntai\sync::selected_course_ids();
$selectedtypes = \local_asyntai\sync::selected_types();
$showcourseids = local_asyntai_show_course_ids();

$courserows = array();
if ($isconnected) {
    foreach (\local_asyntai\sync::all_courses() as $course) {
        $courserows[] = array(
            'id' => $course->id,
            'fullname' => $course->fullname,
            'shortname' => $course->shortname,
            'categoryname' => $course->categoryname,
            'hidden' => empty($course->visible),
            'checked' => in_array((int) $course->id, $selectedcourses, true),
            'shown' => in_array((int) $course->id, $showcourseids, true),
        );
    }
}

$showcategoryids = local_asyntai_show_category_ids();
$categoryrows = array();
if ($isconnected) {
    foreach (\local_asyntai\sync::all_categories() as $category) {
        $categoryrows[] = array(
            'id' => $category->id,
            'name' => $category->fullpath,
            'hidden' => empty($category->visible),
            'shown' => in_array((int) $category->id, $showcategoryids, true),
        );
    }
}

// Only offer activity types this site actually has. An administrator can
// uninstall a module, and asking for its name would then be a fatal error on
// the settings page rather than a missing tick box.
$installedmods = array_keys(core_component::get_plugin_list('mod'));
$typerows = array();
foreach (\local_asyntai\sync::MODULE_TYPES as $type) {
    if (!in_array($type, $installedmods, true)) {
        continue;
    }
    $typerows[] = array(
        'type' => $type,
        'label' => get_string('pluginname', 'mod_' . $type),
        'checked' => in_array($type, $selectedtypes, true),
    );
}

echo $OUTPUT->header();

$data = array(
    'isconnected' => $isconnected,
    'accountemail' => $accountemail,
    'panelurl' => 'https://asyntai.com/dashboard',
    'setupurl' => 'https://asyntai.com/dashboard#setup',
    'reseturl' => (new moodle_url('/local/asyntai/manage.php', array('reset' => 1, 'sesskey' => sesskey())))->out(false),
    'formurl' => (new moodle_url('/local/asyntai/manage.php'))->out(false),
    'sesskey' => sesskey(),
    'hidequiz' => !get_config('local_asyntai', 'showinquiz'),
    'hideassign' => (bool) get_config('local_asyntai', 'hideinassign'),
    'onlyloggedin' => (bool) get_config('local_asyntai', 'onlyloggedin'),
    'hideadmin' => !get_config('local_asyntai', 'showinadmin'),
    'hidestaff' => (bool) get_config('local_asyntai', 'hidestaff'),
    'limitcourses' => (bool) get_config('local_asyntai', 'limitcourses'),
    'syncenabled' => \local_asyntai\sync::enabled(),
    'showpush' => \local_asyntai\sync::enabled() && get_config('local_asyntai', 'pushmode'),
    'pushedat' => get_config('local_asyntai', 'pushedat')
        ? userdate((int) get_config('local_asyntai', 'pushedat')) : '',
    'courses' => $courserows,
    'hascourses' => !empty($courserows),
    'categories' => $categoryrows,
    'hascategories' => !empty($categoryrows),
    'types' => $typerows,
    'showclaim' => (bool) optional_param('claim', 0, PARAM_INT),
    'claimurl' => \local_asyntai\sync::CLAIM_URL . '&state='
        . urlencode((string) get_config('local_asyntai', 'syncstate')),
);

echo $OUTPUT->render_from_template('local_asyntai/manage', $data);

$params = array(
    'expectedOrigin' => 'https://asyntai.com',
    'connectUrl' => 'https://asyntai.com/moodle-auth?platform=moodle',
    'resetUrl' => (new moodle_url('/local/asyntai/manage.php', array('reset' => 1, 'sesskey' => sesskey())))->out(false),
);
$PAGE->requires->js_call_amd('local_asyntai/manage', 'init', array($params));

echo $OUTPUT->footer();
