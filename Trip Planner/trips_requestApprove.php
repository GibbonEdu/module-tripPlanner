<?php
/*
Gibbon: the flexible, open school platform
Founded by Ross Parker at ICHK Secondary. Built by Ross Parker, Sandra Kuipers and the Gibbon community (https://gibbonedu.org/about/)
Copyright © 2010, Gibbon Foundation
Gibbon™, Gibbon Education Ltd. (Hong Kong)

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program. If not, see <http://www.gnu.org/licenses/>.
*/

use Gibbon\Module\TripPlanner\Domain\TripGateway;
use Gibbon\Module\TripPlanner\Domain\TripLogGateway;

require_once __DIR__ . '/moduleFunctions.php';

$cancelOnly = ($_GET['mode'] ?? '') === 'cancel';

$page->breadcrumbs
        ->add(__('Manage Trip Requests'), 'trips_manage.php')
        ->add($cancelOnly ? __('Cancel Request') : __('Approve Request'));

if (!isActionAccessible($guid, $connection2, '/modules/Trip Planner/trips_manage.php')) {
    //Acess denied
    $page->addError(__('You do not have access to this action.'));
} else {

    $gibbonPersonID = $session->get('gibbonPersonID');

    $tripGateway = $container->get(TripGateway::class);

    $tripPlannerRequestID = $_GET['tripPlannerRequestID'] ?? '';
    $trip = $tripGateway->getByID($tripPlannerRequestID);

    $highestAction = getHighestGroupedAction($guid, '/modules/Trip Planner/trips_manage.php', $connection2);
    $canCancelOverride = $highestAction == 'Manage Trips_full' && !empty($trip) && $trip['status'] != 'Cancelled';

    if (empty($tripPlannerRequestID) || empty($trip)) {
        $page->addError(__('Invalid Trip Request Selected.'));
    } elseif ($trip['creatorPersonID'] == $gibbonPersonID && !$canCancelOverride) {
        $page->addError(__('A trip cannot be approved by the same person who created it.'));
    } elseif ($cancelOnly && !$canCancelOverride) {
        $page->addError(__('You do not have access to this action.'));
    } else {
        if (needsApproval($container, $gibbonPersonID, $tripPlannerRequestID) || $canCancelOverride) {
            renderTrip($container, $tripPlannerRequestID, true, false, true, $highestAction);
        } else {
            $approval = $container->get(TripLogGateway::class)->selectBy([
                'tripPlannerRequestID' => $trip['tripPlannerRequestID'],
                'gibbonPersonID' => $gibbonPersonID,
                'action' => 'Approval - Partial'
            ]);

            if ($approval->isNotEmpty()) {
                $page->addMessage(__('You have already approved this trip, it is currently pending additional approval from other users.'));
                renderTrip($container, $tripPlannerRequestID, false);
            } elseif (in_array($trip['status'], ['Rejected', 'Cancelled'])) {
                $page->addMessage(__m('This trip has been {status}. No further edits or approval can be made to it.', ['status' => __(strtolower($trip['status']))]));
            } elseif ($trip['status'] != 'Approved') {
                $page->addError(__('You do not have access to this action.'));
            }
        }
    }
}
