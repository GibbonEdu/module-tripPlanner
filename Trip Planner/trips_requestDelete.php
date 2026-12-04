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

use Gibbon\Forms\Prefab\DeleteForm;
use Gibbon\Module\TripPlanner\Domain\TripGateway;

if (isActionAccessible($guid, $connection2, '/modules/Trip Planner/trips_requestDelete.php') == false) {
    // Access denied
    $page->addError(__('You do not have access to this action.'));
} else {
    // Proceed!
    $tripPlannerRequestID = $_GET['tripPlannerRequestID'] ?? '';

    $tripGateway = $container->get(TripGateway::class);
    $trip = $tripGateway->getByID($tripPlannerRequestID);

    if (empty($tripPlannerRequestID) || empty($trip)) {
        $page->addError(__('You have not specified one or more required parameters.'));
        return;
    }

    $highestAction = getHighestGroupedAction($guid, '/modules/Trip Planner/trips_manage.php', $connection2);
    $canDelete = $highestAction == 'Manage Trips_full' || $trip['creatorPersonID'] == $session->get('gibbonPersonID');

    if (!$canDelete || $trip['status'] != 'Draft') {
        $page->addError(__('You do not have access to this action.'));
        return;
    }

    $form = DeleteForm::createForm($session->get('absoluteURL').'/modules/Trip Planner/trips_requestDeleteProcess.php');
    echo $form->getOutput();
}
