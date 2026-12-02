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

use Gibbon\Data\Validator;
use Gibbon\Module\TripPlanner\Domain\TripCostGateway;
use Gibbon\Module\TripPlanner\Domain\TripDayGateway;
use Gibbon\Module\TripPlanner\Domain\TripGateway;
use Gibbon\Module\TripPlanner\Domain\TripLogGateway;
use Gibbon\Module\TripPlanner\Domain\TripPersonGateway;

require_once '../../gibbon.php';

$_POST = $container->get(Validator::class)->sanitize($_POST);

$tripPlannerRequestID = $_POST['tripPlannerRequestID'] ?? '';
$gibbonSchoolYearID = $_POST['gibbonSchoolYearID'] ?? '';

$URL = $session->get('absoluteURL').'/index.php?q=/modules/Trip Planner/trips_manage.php&gibbonSchoolYearID='.$gibbonSchoolYearID;

if (isActionAccessible($guid, $connection2, '/modules/Trip Planner/trips_requestDelete.php') == false) {
    $URL .= '&return=error0';
    header("Location: {$URL}");
    exit;
} elseif (empty($tripPlannerRequestID)) {
    $URL .= '&return=error1';
    header("Location: {$URL}");
    exit;
} else {
    // Proceed!
    $tripGateway = $container->get(TripGateway::class);
    $trip = $tripGateway->getByID($tripPlannerRequestID);

    $highestAction = getHighestGroupedAction($guid, '/modules/Trip Planner/trips_manage.php', $connection2);
    $canDelete = !empty($trip) && ($highestAction == 'Manage Trips_full' || $trip['creatorPersonID'] == $session->get('gibbonPersonID'));

    if (empty($trip) || $trip['status'] != 'Draft') {
        $URL .= '&return=error2';
        header("Location: {$URL}");
        exit;
    } elseif (!$canDelete) {
        $URL .= '&return=error0';
        header("Location: {$URL}");
        exit;
    }

    $tripGateway->beginTransaction();

    $container->get(TripDayGateway::class)->deleteWhere(['tripPlannerRequestID' => $tripPlannerRequestID]);
    $container->get(TripPersonGateway::class)->deleteWhere(['tripPlannerRequestID' => $tripPlannerRequestID]);
    $container->get(TripCostGateway::class)->deleteWhere(['tripPlannerRequestID' => $tripPlannerRequestID]);
    $container->get(TripLogGateway::class)->deleteWhere(['tripPlannerRequestID' => $tripPlannerRequestID]);

    $experienceTripGateway = 'Gibbon\\Module\\DeepLearning\\Domain\\ExperienceTripGateway';
    if (class_exists($experienceTripGateway)) {
        $container->get($experienceTripGateway)->deleteWhere(['tripPlannerRequestID' => $tripPlannerRequestID]);
    }

    $deleted = $tripGateway->delete($tripPlannerRequestID);

    if ($deleted) {
        $tripGateway->commit();
        $URL .= '&return=success0';
    } else {
        $tripGateway->rollBack();
        $URL .= '&return=error2';
    }

    header("Location: {$URL}");
}
