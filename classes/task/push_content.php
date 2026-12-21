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
 * Weekly upload of course material from a site on a local address.
 *
 * @package     local_asyntai
 * @copyright   2025 Asyntai <hello@asyntai.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_asyntai\task;

/**
 * Sends the ticked course material to Asyntai.
 *
 * Runs only on sites that use the upload instead of web services.
 */
class push_content extends \core\task\scheduled_task {

    /**
     * Task name shown to administrators.
     *
     * @return string
     */
    public function get_name() {
        return get_string('taskpushcontent', 'local_asyntai');
    }

    /**
     * Run the upload.
     *
     * @return void
     */
    public function execute() {
        if (!\local_asyntai\sync::enabled() || !get_config('local_asyntai', 'pushmode')) {
            mtrace('Asyntai: course material upload is not in use on this site.');
            return;
        }
        list($result, $count) = \local_asyntai\sync::push_content();
        mtrace('Asyntai: course material upload: ' . $result . ' (' . $count . ' items).');
    }
}
