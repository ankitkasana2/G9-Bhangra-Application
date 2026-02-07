<?php
// die('jdjjdjjd');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once "Rest.inc.php";
require 'vendor3/autoload.php';
// require 'vendor1/autoload.php';


use Kreait\Firebase\Factory;
use Kreait\Firebase\ServiceAccount;

use Google\Client;

$path = dirname((dirname(__FILE__)));
include_once $path . '/config.inc.php';

global $conn;

$conn = mysqli_connect("localhost", $dbconfig['db_username'], $dbconfig['db_password'], $dbconfig['db_name']);
// Check connection
if (mysqli_connect_errno()) {
    echo "Failed to connect to MySQL: " . mysqli_connect_error();
    exit();
}

class API extends REST
{
    public function processApi()
    {

        $func = strtolower(trim(str_replace("/", "", $_REQUEST['x'])));
        if ((int) method_exists($this, $func) > 0) {
            echo $this->$func();
        } else {
            echo $this->response('', 404);
        }
    }

    // login 
    //original code with username and password
    private function login()
    {
        global $conn;
        $data = file_get_contents("php://input");
        $_POST = json_decode($data, true);

        if (isset($_POST['username']) && isset($_POST['password'])) {
            $username = $_POST['username'];
            $password = $_POST['password'];
            $match_details = mysqli_query($conn, "SELECT id, user_password FROM vtiger_portalinfo WHERE user_name='$username'");

            if ($match_details) {
                $data = mysqli_fetch_assoc($match_details);

                if ($data && hash_equals($data['user_password'], crypt($password, $data['user_password']))) {
                    $get_vtiger_data_query = "SELECT * FROM vtiger_contactscf WHERE contactid='" . $data['id'] . "' AND cf_878='Active'";
                    $get_vtiger_data_query1 = mysqli_query($conn, $get_vtiger_data_query);

                    if (mysqli_num_rows($get_vtiger_data_query1) > 0) {
                        $get_vtiger_data_query2 = "SELECT firstname FROM vtiger_contactdetails WHERE contactid='" . $data['id'] . "';";
                        $result = mysqli_query($conn, $get_vtiger_data_query2);

                        if ($result) {
                            $row = mysqli_fetch_assoc($result);
                            $firstname = $row['firstname'];
                            $this->response(json_encode(array('status' => true, "message" => 'Login Successfully', 'role' => "Student", 'username' => $firstname, "user_id" => $data['id'])), 200);
                        } else {
                            $this->response(json_encode(array('status' => false, "message" => 'Inactive User')), 200);
                        }
                    }
                } else {
                    $match_details = mysqli_query($conn, "SELECT * FROM vtiger_users WHERE user_name='$username'");
                    $data = mysqli_fetch_assoc($match_details);

                    if ($data && hash_equals($data['user_password'], crypt($password, $data['user_password']))) {
                        $name = $data['first_name'] . " " . $data['last_name'];
                        $role_details = mysqli_query($conn, "SELECT * FROM vtiger_user2role WHERE userid=" . $data['id']);
                        $role = mysqli_fetch_assoc($role_details);
                        $roleName = "";

                        if ($role['roleid'] == "H6") {
                            $roleName = 'Instructor';
                        } else if ($role['roleid'] == "H1" || $role['roleid'] == "H2") {
                            $roleName = 'Admin';
                        }

                        $this->response(json_encode(array('status' => true, "message" => 'Login Successfully', 'role' => $roleName, "user_id" => $data['id'], 'name' => $name)), 200);
                    } else {
                        $this->response(json_encode(array('status' => false, "message" => 'Invalid username and password')), 200);
                    }
                }
            } else {
                $this->response(json_encode(array('status' => false, "message" => 'Invalid username and password')), 200);
            }
        } else {
            $this->response(json_encode(array('status' => false, "message" => 'Username and password required')), 200);
        }
    }

    // only user name login
//     private function login()
// {
//     global $conn;
//     $data = file_get_contents("php://input");
//     $_POST = json_decode($data, true);

//     if (isset($_POST['username'])) {
//         $username = $_POST['username'];

//         // First check in student portal table
//         $match_details = mysqli_query($conn, "SELECT id FROM vtiger_portalinfo WHERE user_name='$username'");

//         if ($match_details && mysqli_num_rows($match_details) > 0) {
//             $data = mysqli_fetch_assoc($match_details);

//             $get_vtiger_data_query = "SELECT * FROM vtiger_contactscf WHERE contactid='" . $data['id'] . "' AND cf_878='Active'";
//             $get_vtiger_data_query1 = mysqli_query($conn, $get_vtiger_data_query);

//             if (mysqli_num_rows($get_vtiger_data_query1) > 0) {
//                 $get_vtiger_data_query2 = "SELECT firstname FROM vtiger_contactdetails WHERE contactid='" . $data['id'] . "'";
//                 $result = mysqli_query($conn, $get_vtiger_data_query2);

//                 if ($result) {
//                     $row = mysqli_fetch_assoc($result);
//                     $firstname = $row['firstname'];

//                     $this->response(json_encode(array(
//                         'status' => true,
//                         'message' => 'Login Successfully',
//                         'role' => 'Student',
//                         'username' => $firstname,
//                         'user_id' => $data['id']
//                     )), 200);
//                     return;
//                 }
//             }

//             $this->response(json_encode(array(
//                 'status' => false,
//                 'message' => 'Inactive Student User'
//             )), 200);
//             return;
//         }

//         // Else check in admin/instructor users table
//         $match_details = mysqli_query($conn, "SELECT * FROM vtiger_users WHERE user_name='$username'");

//         if ($match_details && mysqli_num_rows($match_details) > 0) {
//             $data = mysqli_fetch_assoc($match_details);
//             $name = $data['first_name'] . " " . $data['last_name'];

//             $role_details = mysqli_query($conn, "SELECT * FROM vtiger_user2role WHERE userid=" . $data['id']);
//             $role = mysqli_fetch_assoc($role_details);
//             $roleName = "";

//             if ($role['roleid'] == "H6") {
//                 $roleName = 'Instructor';
//             } else if ($role['roleid'] == "H1" || $role['roleid'] == "H2") {
//                 $roleName = 'Admin';
//             }

//             $this->response(json_encode(array(
//                 'status' => true,
//                 'message' => 'Login Successfully',
//                 'role' => $roleName,
//                 'user_id' => $data['id'],
//                 'name' => $name
//             )), 200);
//             return;
//         }

//         // If no match found in either table
//         $this->response(json_encode(array(
//             'status' => false,
//             'message' => 'Invalid username'
//         )), 200);
//     } else {
//         $this->response(json_encode(array(
//             'status' => false,
//             'message' => 'Username is required'
//         )), 200);
//     }
// }



    // studnet Class list
    private function classlist()
    {

        global $conn;
        $contact_id = $_GET['id'];
        $get_vtiger_data_query = "SELECT * FROM vtiger_contactscf WHERE contactid='$contact_id' AND cf_878='Active'";
        $get_vtiger_data_query1 = mysqli_query($conn, $get_vtiger_data_query);

        $row_data = mysqli_fetch_assoc($get_vtiger_data_query1);
        $classname = $row_data['cf_876'] . " " . $row_data['cf_874'] . " Classes";
        $classlist = array("classname" => $classname, "type" => $row_data['cf_876'], "location" => $row_data['cf_872'], "time" => $row_data['cf_904'], "instructor_name" => $row_data['cf_962']);
        $this->response($this->json($classlist), 200);
        // print_r($get_vtiger_data_data);

    }
    //get class video
    private function classvideo()
    {
        global $conn;
        $location = $_GET['location'];
        $classname = $_GET['classname'];
        $classtime = $_GET['classtime'];
        $intructor_name = $_GET['instructor_name'];

        $category_sql = "SELECT * FROM uploded_videos WHERE `location` = '$location' AND `category` = '$classname' AND `time` = '$classtime' AND `instructor_name` = '$intructor_name' ";

        $encode_cat_name = array();
        $category_query = mysqli_query($conn, $category_sql);
        if (mysqli_num_rows($category_query) > 0) {
            while ($category_row = mysqli_fetch_assoc($category_query)) {
                $encode_cat_name[] = array('name' => $category_row['video_title'], 'url' => "https://www.sales.g9media.ca/portal/api/uploded_videos/" . $category_row['video_url'], 'time' => $category_row['time'], 'date' => $category_row['recorded_date']);
            }
        }
        $this->response($this->json($encode_cat_name), 200);
    }
    //get Class Notes
    private function getnotes()
    {
        global $conn;
        $user_id = $_GET['user_id'];

        $limit = 5;

        if (isset($_REQUEST['limit'])) {
            $limit = $_REQUEST['limit'];
        }

        if (isset($_REQUEST['page'])) {
            $page = $_REQUEST['page'] - 1;
            $offset = $page * $limit;
        } else {
            $offset = 0;
        }

        $category_sql = "SELECT * FROM vtiger_modcomments WHERE `related_to` = '$user_id' limit $offset,$limit";
        $comments = array();
        $category_query = mysqli_query($conn, $category_sql);

        $countsql = "SELECT * FROM vtiger_modcomments WHERE `related_to` = '$user_id'";
        $count_query = mysqli_query($conn, $countsql);
        $count = mysqli_num_rows($count_query);
        if (mysqli_num_rows($category_query) > 0) {
            while ($category_row = mysqli_fetch_assoc($category_query)) {
                $comments[] = array('commentsid' => $category_row['modcommentsid'], 'comment' => $category_row['commentcontent'], 'user_id' => $category_row['related_to'], 'count' => $count);
            }
        }
        $this->response($this->json($comments), 200);
    }

    private function sendabsent()
    {
        global $conn;

        $data = file_get_contents("php://input");
        $notif = json_decode($data, true);
        // print_r($data);
        $category_sql = "INSERT INTO vtiger_absent SET student_id='" . $notif['student_id'] . "', location='" . $notif['location'] . "', reason='" . $notif['reason'] . "'";

        if (mysqli_query($conn, $category_sql)) {
            $message = array('status' => true, "message" => "send Absent successfully");
        } else {
            $message = array('status' => false, "message" => "Error");
        }

        $this->response($this->json($message), 200);
    }
    // Class Cancel
    private function request_form()
    {
        global $conn;
        $data = file_get_contents("php://input");
        $_POST = json_decode($data, true);
        $Please = $_POST['Please'];
        $Please = implode(" |##| ", $Please);
        $firstname = $_POST['firstname'];
        $lastname = $_POST['lastname'];
        $phone = $_POST['phone'];
        $class_location = $_POST['class_location'];
        $Notes = $_POST['textarea634'];

        $cf_956 = $_POST['cf_956'];
        $currentdate = date("Y-m-d");

        $get_message_activity_sql = mysqli_query($conn, "SELECT vtiger_contactdetails.contactid FROM vtiger_contactdetails INNER JOIN vtiger_contactscf ON vtiger_contactdetails.firstname='$firstname' AND vtiger_contactdetails.lastname = '$lastname' AND vtiger_contactdetails.mobile = '$phone' AND vtiger_contactscf.cf_872 = '$class_location'");
        $message_activity_data = mysqli_fetch_assoc($get_message_activity_sql);
        $contact_id = $message_activity_data['contactid'];


        $getRegiStatus = mysqli_query($conn, "SELECT cf_878 FROM vtiger_contactscf WHERE contactid = '$contact_id'");
        $getRegiStatusData = mysqli_fetch_assoc($getRegiStatus);

        if ($getRegiStatusData['cf_878'] == 'Inactive') {
            mysqli_query($conn, "UPDATE vtiger_contactscf SET cf_878='Active' WHERE contactid='$contact_id'");
        }

        if (!empty($contact_id)) {

            $this->response($this->json(array('status' => true, 'message' => 'Request form received ' . $Notes . ' website')), 200);
        } else {

            $this->response($this->json(array('status' => false, 'message' => 'Invalid details please check details')), 200);
        }
    }

    //---Notificaton api----


    private function sendnotification()
    {
        global $conn;

        $data = file_get_contents("php://input");
        $notif = json_decode($data, true);

        $timezone = $notif['timezone'];

        date_default_timezone_set($timezone);
 
        // Get the current time
        $time = date('Y-m-d H:i:s');
        // Insert notification into the database
        $category_sql = "INSERT INTO vtiger_notification (from_id, to_id, message, date, classname, location, time, type) VALUES ('" . $notif['from_id'] . "', '" . $notif['to_id'] . "', '" . $notif['message'] . "', '" . $time . "', '" . $notif['classname'] . "', '" . $notif['location'] . "', '" . $notif['time'] . "', '" . $notif['type'] . "')";

        if (mysqli_query($conn, $category_sql)) {
            $message = array('status' => true, "message" => "Send notification successfully");
        } else {
            $message = array('status' => false, "message" => "Error");
        }

        // Call the notification function with the notification data
        $this->notification($notif);

        $this->response($this->json($message), 200);
    }

    private function notification($notif)
    {
        // die('hello');
        global $conn;

        // Firebase project ID
        $projectId = 'g9-bhangra-academy-25e09'; // Replace with your Firebase project ID

        // Function to get access token
        function getAccessToken()
        {

            $client = new Client();

            $client->setAuthConfig('g9-bhangra-academy-25e09-firebase-adminsdk-4a9rj-95d3e71e7a.json');
            $client->addScope('https://www.googleapis.com/auth/cloud-platform');

            $accessToken = $client->fetchAccessTokenWithAssertion();
            if (isset($accessToken['error'])) {
                throw new Exception('Error fetching access token: ' . $accessToken['error']);
            }

            return $accessToken['access_token'];
        }

        // Function to send notification
        function sendNotification($deviceToken, $user, $message, $projectId, $accessToken, $classname_vk)
        {

            $url = 'https://fcm.googleapis.com/v1/projects/' . $projectId . '/messages:send';

            $fields = array(
                'message' => array(
                    'token' => $deviceToken,
                    'notification' => array(
                        'title' => $user. ' (' . $classname_vk . ')',
                        'body' => $message
                    )
                )
            );
            // print_r($fields);

            $headers = array(
                'Content-Type: application/json',
                // 'Authorization: Bearer ya29.c.c0AY_VpZi-QtWsye4u-nwSTNIBZATWsqgyOSCRAColaFWGviG2U3vjoNHQeLDlqoakR4pKEaH8S2isffMEYkNH1blr-8RUxizydxOiorrpwA93Sq-3v2A7x_gpvOmD4LEwUHEICdhaRwNQAMSElLzVI089XQzOsKMXVpCR-PvnS_tqmpPQDEzHcB6gveuV8DIbX0ihrw-tjmC3F1bLwuzYm3JCKEumAhDgW3n6nHlQD-FumrNmE2gzrYlOqpIp3TRz0cl6p-JYTIWzMA9pm_SImAKG4FcUdPlElfglVs5JIqPRerOke-BeJVJMETDzmPzTD8tgrIZ5jiG5GYLABuTDlOsjY8W_24-fNcCp-esTLqnzIKyPsL8lepEWAAE387PS6udt-828zU92mdwc2ZsFeJBtZSz389wn_YQWVrFUXBhr29mefM620f1FBW0cyy28do55nZSp6d4fwg_QXs_wIj5phIdpnFlYZVQ78R7aYJWWd5175bswrodncg--0BxaXOyzmZSBI9XWpzbQSVYIOIo-mkie9vyl4j4l82BSqM9V_e8RIlUgWwOswq1bX49ccwJmsleWlfp6x3oJ1OfXU9JiankjvZpfFuJtewRjidu607g_5S7geJfgIkmo5VwZXwFZMVWFlI8u-jStaz005mpMIpwxik_mzFM1zUlJMRg4iV8_9Ydx98vBBurgp786qt3jgwVWtRfwZMSj2U3kY-qQhBSQ-9_SabpsXFsuzv4-VyzSRYUy6Md84Ic0v4qOZplWIS6O1ZwY7o1R0cmZmg1VIZ0eYrX7IdlZ4oqxR9udWehuwYmnrnboFucXVO4lyotgU932lvwaVVcJ6guMXpqRoJRqkm1moizxpIjaJ57-RQUOw4qz9cz7JUFRwgfjF_fc2rZ_75O_J_FXUQeIxUis-svyYeJWj3B5mUrXxlJIYeSmVibSs48cUIxtVd6x_Ok7n4w4W1g8ppyaJk0_6oIeOmB2ZZmYqlR-Upw4BlRvx7cr1IRe2iS'
                'Authorization: Bearer ' . $accessToken
            );
            // print_r($headers);

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));

            $result = curl_exec($ch);
            //print_r( $result);
            if ($result === FALSE) {
                die('Curl failed: ' . curl_error($ch));
            }

            curl_close($ch);
            return $result;
        }

        try {
            $accessToken = getAccessToken();
            // echo $accessToken;
            // die();

            $from_id = $notif['from_id'];
            $to_id = $notif['to_id'];
            $message = $notif['message'];
            $location = $notif['location'];
            // $type = $_GET['type'];
            $time = $notif['time'];
            $classname_vk = $notif['classname'];

            // Get username of from_id
            $sql_from = "SELECT username FROM usermobile_devicetoken WHERE user_id = $from_id";
            $result_from = mysqli_query($conn, $sql_from);

            if (mysqli_num_rows($result_from) > 0) {
                $from_user = mysqli_fetch_assoc($result_from);
                $user = $from_user['username'];

                if ($to_id == 'all') {
                    // die('dddd');
                    if ($from_id == 1) {
                        $class_query = mysqli_query($conn, "SELECT * FROM `vtiger_contactscf` WHERE cf_872 = '$location' AND cf_904='$time' AND cf_878='Active'");
                    } else {
                        $class_query = mysqli_query($conn, "SELECT * FROM `vtiger_contactscf` WHERE cf_872 = '$location' AND cf_904='$time' AND cf_878='Active'  AND cf_962 = '$user'");
                    }
                    if (mysqli_num_rows($class_query) > 0) {
                        while ($row_data = mysqli_fetch_assoc($class_query)) {
                            $classname = $row_data['cf_876'] . " " . $row_data['cf_874'] . " Classes";
                            $user1      = $row_data['cf_962'];
                            if ($classname_vk == $classname) {
                                $user_details_query = mysqli_query($conn, "SELECT * FROM vtiger_contactdetails WHERE contactid= " . $row_data['contactid']);
                                $user_details_data = mysqli_fetch_assoc($user_details_query);
                                $user_name = $user_details_data['firstname'] . " " . $user_details_data['lastname'];
                                $originalDate = $row_data['cf_950'];
                                if ($originalDate) {
                                    $newDate = date('M d, Y', strtotime($originalDate));
                                } else {
                                    $newDate = "";
                                }
                                $student_id = $row_data['contactid'];
                                //    echo $sql_to_all = "SELECT device_token FROM usermobile_devicetoken WHERE user_id = '$student_id'";

                                if ($from_id == 1) {
                                    //  die('iz');
                                    $sql_to_all = "SELECT device_token FROM usermobile_devicetoken WHERE user_id = '$student_id' OR username = '$user1'";
                                } else {
                                    $sql_to_all = "SELECT device_token FROM usermobile_devicetoken WHERE user_id = '$student_id'";
                                }
                                $result_to_all = mysqli_query($conn, $sql_to_all);

                                if (mysqli_num_rows($result_to_all) > 0) {
                                    while ($to_user = mysqli_fetch_assoc($result_to_all)) {
                                        $deviceToken = $to_user['device_token'];
                                        // print_r($deviceToken);
                                        $response = sendNotification($deviceToken, $user, $message, $projectId, $accessToken, $classname_vk);
                                        // Print response
                                        // echo $response;
                                    }
                                } else {
                                    // echo "No device tokens found for 'all'.";
                                }
                                // $student[] = array('student' => $user_name,'first_class' => $newDate, 'student_id' => $row_data['contactid']);
                            }
                        }
                    }
                    // Send notifications to all users

                } elseif ($to_id == 'admin') {
                    // Send notification to admin user(s)
                    $sql_to_admin = "SELECT device_token FROM usermobile_devicetoken WHERE role = 'admin'";
                    $result_to_admin = mysqli_query($conn, $sql_to_admin);

                    if (mysqli_num_rows($result_to_admin) > 0) {
                        while ($to_user = mysqli_fetch_assoc($result_to_admin)) {
                            $deviceToken = $to_user['device_token'];
                            // Send notification
                            $response = sendNotification($deviceToken, $user, $message, $projectId, $accessToken, $classname_vk);
                            // Print response
                            // echo $response;
                        }
                        // Update notification status to 1 for admin
                        $update_sql = "UPDATE vtiger_notification SET status = 1 WHERE from_id = $from_id AND to_id = 'admin' AND message = '$message'";
                        mysqli_query($conn, $update_sql);
                    } else {
                        // echo "Device token for admin not found.";
                    }
                } else {
                    // Get device token of to_id
                    $sql_to = "SELECT device_token FROM usermobile_devicetoken WHERE user_id = '$to_id' OR username = '$to_id'";
                    $result_to = mysqli_query($conn, $sql_to);

                    if (mysqli_num_rows($result_to) > 0) {
                        $to_user = mysqli_fetch_assoc($result_to);
                        $deviceToken = $to_user['device_token'];
                        // Send notification
                        $response = sendNotification($deviceToken, $user, $message, $projectId, $accessToken, $classname_vk);

                        // Update notification status to 1
                        $update_sql = "UPDATE vtiger_notification SET status = 1 WHERE from_id = $from_id AND to_id = $to_id AND message = '$message'";
                        mysqli_query($conn, $update_sql);

                        // Print response
                        // echo $response;
                    } else {
                        // echo "Device token for to_id $to_id not found.";
                    }
                }
            } else {
                echo "Username for from_id $from_id not found.";
            }
        } catch (Exception $e) {
            echo 'An error occurred: ' . $e->getMessage();
        }
    }

    //     function registerDeviceToken($database, $user_id, $username, $device_token)
    // {
    //     try {
    //         // Reference to the 'deviceTokens' node in Firebase
    //         $reference = $database->getReference('deviceTokens');

    //         // Push a new device token entry to the database
    //         $newToken = $reference->push([
    //             'user_id' => $user_id,
    //             'username' => $username,
    //             'device_token' => $device_token,
    //             'timestamp' => time()  // Optional: Add a timestamp or any other metadata
    //         ]);

    //         return true; // Successfully registered device token
    //     } catch (Exception $e) {
    //         echo 'Error registering device token: ' . $e->getMessage();
    //         return false; // Failed to register device token
    //     }
    // }


    private function get_notification()
    {
        global $conn;
        $data = file_get_contents("php://input");
        $_POST = json_decode($data, true);

        $user_id = $_GET['id'];
    
        $classname = $_GET['classname'];
        $form_id = $_GET['from_id'];
        $location = $_GET['location'];
        $time = $_GET['time'];
        $type = $_GET['type'];
        $start = $_GET['start'];
        $limit = 100;
        if (!$start) {
            $start = 0;
        }
        $category_sqlcount = "SELECT count(id) as totalcount FROM vtiger_notification WHERE `to_id` = '$form_id' OR from_id = '$form_id'";
        $querycount = mysqli_query($conn, $category_sqlcount);
        $category_rowcount = mysqli_fetch_assoc($querycount);
        $totalcount = $category_rowcount['totalcount'];

       $category_sql = "SELECT * FROM vtiger_notification WHERE `to_id` = '$user_id' OR from_id = '$form_id' order by id desc";
        $comments = array();
        $readby = 0;
        $category_query = mysqli_query($conn, $category_sql);
        $type_dk = '';
        if (mysqli_num_rows($category_query) > 0) {
            while ($category_row = mysqli_fetch_assoc($category_query)) {
                // print_r($category_row);die;
                // echo $category_row['type'];
                if ($category_row['type'] == 'student') {


                    $user_details_query = mysqli_query($conn, "SELECT * FROM vtiger_contactdetails WHERE contactid= '" . $category_row['from_id'] . "'");
                    $senderName = '';
                    if (mysqli_num_rows($user_details_query) > 0) {
                        $user_details_data = mysqli_fetch_assoc($user_details_query);
                        // print_r($user_details_data);
                        // die("ankit");
                        $senderName = $user_details_data['firstname'] . " " . $user_details_data['lastname'];
                    }
                } else {
                    $user_details_query = mysqli_query($conn, "SELECT * FROM vtiger_users WHERE id= '" . $category_row['from_id'] . "'");
                    $senderName = '';
                    if (mysqli_num_rows($user_details_query) > 0) {
                        $user_details_data = mysqli_fetch_assoc($user_details_query);
                        $senderName = $user_details_data['first_name'] . " " . $user_details_data['last_name'];
                    }
                }
                if ($category_row['from_id'] == $form_id) {
                    $type_dk = 'send';
                } else {
                    $type_dk = 'recived';
                }
                //if($category_row['to_id'] == $user_id)
                $notif_read = mysqli_query($conn, "SELECT * FROM vtiger_notification_readby WHERE `message_id` = '" . $category_row['id'] . "' AND `read_by`= '" . $user_id . "'");
                $readby = 0;
                if (mysqli_num_rows($notif_read) > 0) {
                    $readby = 1;
                }

                $comments[] = array('message' => mb_convert_encoding($category_row['message'], 'UTF-8', 'UTF-8'), 'read' => $readby, 'user_id' => $user_id, 'message_id' => $category_row['id'], 'fromid' => $category_row['from_id'], 'date' => $category_row['date'], 'classname' => mb_convert_encoding($category_row['classname'], 'UTF-8', 'UTF-8'), 'location' => mb_convert_encoding($category_row['location'], 'UTF-8', 'UTF-8'), 'time' => $category_row['time'], "sender_name" =>mb_convert_encoding($senderName, 'UTF-8', 'UTF-8'), 'type' => $type_dk);
            }
            // print_r( $comments);
        }
        if ($type = "student") {
            $get_vtiger_data_query = "SELECT * FROM vtiger_contactscf WHERE contactid='$form_id' AND cf_878='Active'";
            $get_vtiger_data_query1 = mysqli_query($conn, $get_vtiger_data_query);
            $row_data = mysqli_fetch_assoc($get_vtiger_data_query1);
            $classname = $row_data['cf_876'] . " " . $row_data['cf_874'] . " Classes";
            $senderName = $row_data['firstname'] . " " . $row_data['lastname'];
            $category_sql = "SELECT * FROM vtiger_notification WHERE `to_id` = 'all'  AND classname='$classname' AND location ='" . $row_data['cf_872'] . "' AND time ='" . $row_data['cf_904'] . "'";
            $category_query = mysqli_query($conn, $category_sql);
            if (mysqli_num_rows($category_query) > 0) {
                while ($category_row = mysqli_fetch_assoc($category_query)) {

                    $notif_read = mysqli_query($conn, "SELECT * FROM vtiger_notification_readby WHERE `message_id` = '" . $category_row['id'] . "' AND `read_by`= '" . $user_id . "'");
                    $readby = 0;
                    if (mysqli_num_rows($notif_read) > 0) {
                        $readby = 1;
                    }
                    $comments[] = array('message' => mb_convert_encoding($category_row['message'], 'UTF-8', 'UTF-8'), 'read' => $readby, 'user_id' => $user_id, 'message_id' => $category_row['id'], 'fromid' => $category_row['from_id'], 'date' => $category_row['date'], 'classname' => mb_convert_encoding($category_row['classname'], 'UTF-8', 'UTF-8'), 'location' => mb_convert_encoding($category_row['location'], 'UTF-8', 'UTF-8'), 'time' => $category_row['time'], "sender_name" =>mb_convert_encoding($senderName, 'UTF-8', 'UTF-8'), 'type' => $type_dk);
                    // $comments[] = array('message' => mb_convert_encoding($category_row['message'], 'UTF-8', 'UTF-8'), 'read' =>mb_convert_encoding($readby, 'UTF-8', 'UTF-8'), 'user_id' => $user_id, 'message_id' => $category_row['id'], 'fromid' => $category_row['from_id'], 'date' => $category_row['date'], 'classname' => $category_row['classname'], 'location' => $category_row['location'], 'time' => $category_row['time'], "sender_name" => $senderName,'type' => 'recived');
                }
            }
        }

        function sortByClassname($a, $b)
        {
            return strcmp($b['date'], $a['date']);
        }
        // ini_set('display_errors', 1);
        // ini_set('display_startup_errors', 1);
        // error_reporting(E_ALL);
        usort($comments, 'sortByClassname');
        $response["count"] = $totalcount;
        $response["comments"] = $comments;
        // print_r($response);
        //   echo json_encode($response);
        // $jsonResponse = json_encode($response);
        // if (json_last_error() !== JSON_ERROR_NONE) {
        //     echo 'JSON encoding error: ' . json_last_error_msg();
        //     die();
        // }
        // echo $jsonResponse;
        // die("sdfdsf");

        //print_r($response);
        //die();
        $this->response($this->json($comments), 200);
    }

    //get admin notification
    private function admin_get_notification()
    {
        global $conn;
        $data = file_get_contents("php://input");
        $_POST = json_decode($data, true);

        $user_id = $_GET['id'];
        $classname = $_GET['classname'];
        $location = $_GET['location'];
        $time = $_GET['time'];
        $type = $_GET['type'];


        $category_sql = "SELECT * FROM vtiger_notification order by id desc limit 0,100";
        $comments = array();
        $readby = 0;
        $category_query = mysqli_query($conn, $category_sql);

        if (mysqli_num_rows($category_query) > 0) {
            while ($category_row = mysqli_fetch_assoc($category_query)) {
                // print_r($category_row);
                // die();
                $user_details_query = mysqli_query($conn, "SELECT * FROM vtiger_users WHERE id= '" . $category_row['from_id'] . "'");
                $senderName = '';
                $type_dk = '';
                if ($category_row['from_id'] == 1) {
                    $type_dk = 'send';
                } else {
                    $type_dk = 'recived';
                }
                if (mysqli_num_rows($user_details_query) > 0) {
                    $user_details_data = mysqli_fetch_assoc($user_details_query);

                    $senderName = $user_details_data['first_name'] . " " . $user_details_data['last_name'];
                }
                $notif_read = mysqli_query($conn, "SELECT * FROM vtiger_notification_readby WHERE `message_id` = '" . $category_row['id'] . "' ");
                // echo("SELECT * FROM vtiger_notification_readby WHERE `message_id` = '" . $category_row['id']. " ");
                $readby = 0;
                if (mysqli_num_rows($notif_read) > 0) {
                    $readby = 1;
                }
                $comments[] = array('message' => mb_convert_encoding($category_row['message'], 'UTF-8', 'UTF-8'), 'read' => $readby, 'user_id' => $user_id, 'message_id' => $category_row['id'], 'fromid' => $category_row['from_id'], 'date' => $category_row['date'], 'classname' => mb_convert_encoding($category_row['classname'], 'UTF-8', 'UTF-8'), 'location' => mb_convert_encoding($category_row['location'], 'UTF-8', 'UTF-8'), 'time' => $category_row['time'], "sender_name" =>mb_convert_encoding($senderName, 'UTF-8', 'UTF-8'), 'type' => $type_dk);

                // $comments[] = array('message' => $category_row['message'], 'read' => $readby, 'user_id' => $user_id, 'message_id' => $category_row['id'], 'fromid' => $category_row['from_id'], 'date' => $category_row['date'], 'classname' => $category_row['classname'], 'location' => $category_row['location'], 'time' => $category_row['time'], "sender_name" => $senderName, "type" => $type_dk);
            }
        }
        // if ($type = "student") {
        //     $get_vtiger_data_query = "SELECT * FROM vtiger_contactscf WHERE contactid='$user_id' AND cf_878='Active'";
        //     $get_vtiger_data_query1 = mysqli_query($conn, $get_vtiger_data_query);
        //     $row_data = mysqli_fetch_assoc($get_vtiger_data_query1);
        //     $classname = $row_data['cf_876'] . " " . $row_data['cf_874'] . " Classes";
        //     $senderName = $row_data['firstname'] . " " . $row_data['lastname'];
        //     $category_sql = "SELECT * FROM vtiger_notification WHERE `to_id` = 'all'  AND classname='$classname' AND location ='" . $row_data['cf_872'] . "' AND time ='" . $row_data['cf_904'] . "'";
        //     $category_query = mysqli_query($conn, $category_sql);
        //     if (mysqli_num_rows($category_query) > 0) {
        //         while ($category_row = mysqli_fetch_assoc($category_query)) {
        //             // print_r($category_row);
        //             // die();
        //             $notif_read = mysqli_query($conn, "SELECT * FROM vtiger_notification_readby WHERE `message_id` = '" . $category_row['id'] . "' AND `read_by`= '" . $user_id . "'");
        //             $readby = 0;
        //             if (mysqli_num_rows($notif_read) > 0) {
        //                 $readby = 1;
        //             }

        //             $comments[] = array('message' => $category_row['message'], 'read' => $readby, 'user_id' => $user_id, 'message_id' => $category_row['id'], 'fromid' => $category_row['from_id'], 'date' => $category_row['date'], 'classname' => $category_row['classname'], 'location' => $category_row['location'], 'time' => $category_row['time'], "sender_name" => $senderName, "type" => 'send');
        //         }
        //     }
        // }

        $this->response($this->json($comments), 200);
    }

    //get total notification
    private function total_notification()
    {
        global $conn;
        $data = file_get_contents("php://input");
        $_POST = json_decode($data, true);
        $user_id = $_GET['id'];
        $type = $_GET['type'];
        $from_id = $_GET['from_id'];
        $category_sql = "SELECT * FROM vtiger_notification WHERE `to_id` = '$user_id' OR from_id = '$from_id'";

        $comments = array();
        $readby = 0;
        $category_query = mysqli_query($conn, $category_sql);
        if (mysqli_num_rows($category_query) > 0) {
            while ($category_row = mysqli_fetch_assoc($category_query)) {
                $notif_read = mysqli_query($conn, "SELECT * FROM vtiger_notification_readby WHERE `message_id` = '" . $category_row['id'] . "' AND read_by = '" . $user_id . "'");

                if (mysqli_num_rows($notif_read) == 0) {
                    $readby++;
                }
            }
        }

        if ($type = "student") {
            $get_vtiger_data_query = "SELECT * FROM vtiger_contactscf WHERE contactid='$user_id' AND cf_878='Active'";
            $get_vtiger_data_query1 = mysqli_query($conn, $get_vtiger_data_query);
            $row_data = mysqli_fetch_assoc($get_vtiger_data_query1);
            $classname = $row_data['cf_876'] . " " . $row_data['cf_874'] . " Classes";

            $category_sql = "SELECT * FROM vtiger_notification WHERE `to_id` = 'all'  AND classname='$classname' AND location ='" . $row_data['cf_872'] . "' AND time ='" . $row_data['cf_904'] . "'";
            $category_query = mysqli_query($conn, $category_sql);

            if (mysqli_num_rows($category_query) > 0) {
                while ($category_row = mysqli_fetch_assoc($category_query)) {
                    $notif_read = mysqli_query($conn, "SELECT * FROM vtiger_notification_readby WHERE `message_id` = '" . $category_row['id'] . "' AND read_by = '" . $user_id . "'");

                    if (mysqli_num_rows($notif_read) == 0) {
                        $readby++;
                    }
                }
            }

            // if (mysqli_num_rows($category_query) > 0) {
            //     $readby++;
            // }
        }

        $this->response($this->json(array('total' => $readby)), 200);
    }

    //admin total notification
    private function admin_total_notification()
    {
        global $conn;
        $data = file_get_contents("php://input");
        $_POST = json_decode($data, true);
        $user_id = $_GET['id'];
        $type = $_GET['type'];
        $category_sql = "SELECT * FROM vtiger_notification";

        $comments = array();
        $readby = 0;
        $category_query = mysqli_query($conn, $category_sql);
        if (mysqli_num_rows($category_query) > 0) {
            while ($category_row = mysqli_fetch_assoc($category_query)) {
                $notif_read = mysqli_query($conn, "SELECT * FROM vtiger_notification_readby WHERE `message_id` = '" . $category_row['id'] . "'");

                if (mysqli_num_rows($notif_read) == 0) {
                    $readby++;
                }
            }
        }
        if ($type = "student") {
            $get_vtiger_data_query = "SELECT * FROM vtiger_contactscf WHERE contactid='$user_id' AND cf_878='Active'";
            $get_vtiger_data_query1 = mysqli_query($conn, $get_vtiger_data_query);
            $row_data = mysqli_fetch_assoc($get_vtiger_data_query1);
            $classname = $row_data['cf_876'] . " " . $row_data['cf_874'] . " Classes";

            $category_sql = "SELECT * FROM vtiger_notification WHERE `to_id` = 'all'  AND classname='$classname' AND location ='" . $row_data['cf_872'] . "' AND time ='" . $row_data['cf_904'] . "'";
            $category_query = mysqli_query($conn, $category_sql);
            if (mysqli_num_rows($category_query) > 0) {
                $readby++;
            }
        }
        $this->response($this->json(array('total' => $readby)), 200);
    }

    private function message_read()
    {
        global $conn;
        $data = file_get_contents("php://input");
        $data = json_decode($data, true);

        $sql = "INSERT INTO vtiger_notification_readby SET message_id='" . $data['message_id'] . "', read_by = '" . $data['id'] . "'";

        if (mysqli_query($conn, $sql)) {
            $message = array('status' => true, "message" => "send read notifiy successfully");
        } else {
            $message = array('status' => false, "message" => "Error");
        }
        $this->response($this->json($message), 200);
    }
    //--Notificaton api--

    //get student details
    private function get_user_details()
    {
        global $conn;
        $id = $_GET['user_id'];

        $user_details_query = mysqli_query($conn, "SELECT * FROM vtiger_contactdetails WHERE contactid=$id");
        $user_details_data = mysqli_fetch_assoc($user_details_query);
        if ($user_details_data) {
            $this->response($this->json(array('status' => true, 'data' => $user_details_data)), 200);
        }
        $this->response($this->json(array('status' => false, 'data' => $user_details_data)), 200);
    }

    //get instructor details
    private function get_instructor_details()
    {
        global $conn;
        $id = $_GET['user_id'];

        $user_details_query = mysqli_query($conn, "SELECT * FROM vtiger_users WHERE id=$id");
        $user_details_data = mysqli_fetch_assoc($user_details_query);
        if ($user_details_data) {
            $this->response($this->json(array('status' => true, 'data' => $user_details_data)), 200);
        }
        $this->response($this->json(array('status' => false, 'data' => $user_details_data)), 200);
    }

    //get admin details
    private function get_admin_details()
    {
        global $conn;
        $id = $_GET['user_id'];

        $admin_details_query = mysqli_query($conn, "SELECT * FROM vtiger_users WHERE id=$id");
        $admin_details_data = mysqli_fetch_assoc($admin_details_query);
        if ($admin_details_data) {
            $this->response($this->json(array('status' => true, 'data' => $admin_details_data)), 200);
        }
        $this->response($this->json(array('status' => false, 'data' => $admin_details_data)), 200);
    }





    //update student
    private function update_user_details()
    {

        global $conn;
        $data = file_get_contents("php://input");
        $data = json_decode($data, true);

        $user_details_query = mysqli_query($conn, "UPDATE vtiger_contactdetails SET firstname='" . $data['firstname'] . "', lastname='" . $data['lastname'] . "', email='" . $data['email'] . "',mobile='" . $data['mobile'] . "' WHERE contactid=" . $data['id']);
        if ($user_details_query) {
            $this->response($this->json(array('status' => true)), 200);
        }
        $this->response($this->json(array('status' => false)), 200);
    }

    //update instructor
    private function update_instructor_details()
    {

        global $conn;
        $data = file_get_contents("php://input");
        $data = json_decode($data, true);

        $logfile = 'application.log';
        $date = date('Y-m-d H:i:s');
        $formattedMessage = "[$date]" . PHP_EOL;
        file_put_contents($logfile, $formattedMessage, FILE_APPEND);

        $user_details_query = mysqli_query($conn, "UPDATE vtiger_users SET phone_mobile='" . $data['phone_mobile'] . "' WHERE id=" . $data['id']);
        if ($user_details_query) {
            $this->response($this->json(array('status' => true)), 200);
        }
        $this->response($this->json(array('status' => false)), 200);
    }

    //update admin
    private function update_admin_details()
    {
        global $conn;
        $data = file_get_contents("php://input");
        $data = json_decode($data, true);

        $logfile = 'application.log';
        $date = date('Y-m-d H:i:s');
        $formattedMessage = "[$date]" . PHP_EOL;
        file_put_contents($logfile, $formattedMessage, FILE_APPEND);

        $admin_details_query = mysqli_query($conn, "UPDATE vtiger_users SET first_name='" . $data['first_name'] . "', last_name='" . $data['last_name'] . "' WHERE id=" . $data['id']);
        if ($admin_details_query) {
            $this->response($this->json(array('status' => true)), 200);
        }
        $this->response($this->json(array('status' => false)), 200);
    }


    //get Instructor Class
    private function get_instructor_class()
    {

        global $conn;
        $name = $_GET['name'];
        $date = date('d-m-Y');
        $class = $_GET['classname'];
        $where = '';
        if (isset($_GET['location'])) {
            $location = $_GET['location'];
            $where = "AND cf_872 = '$location'";
        }

        $data = file_get_contents("php://input");
        $data = json_decode($data, true);
        $classlist = array();
        $class_query = mysqli_query($conn, "SELECT * FROM `vtiger_contactscf` WHERE cf_962 = '$name' AND cf_878='Active' $where  group by cf_872,cf_874,cf_876,cf_904 order by cf_872 ASC");
        $others_class_query = mysqli_query($conn, "SELECT * FROM `vtiger_contactscf` WHERE cf_962 != '$name' AND cf_972 != '$name' AND cf_878='Active' $where group by cf_872,cf_874,cf_876,cf_904 order by cf_872 ASC");
        // $instructor_attendence = mysqli_query($conn, "SELECT * FROM `instructor_class_attendence` WHERE  date = '$date' AND classname = '$class' AND instructor_name ='$name'" );

        // $extra_class_query = mysqli_query($conn,"SELECT * FROM `viteger_extra_classes` WHERE instructor = '$name' order by cf_872 ASC" );
        // print_r("SELECT * FROM `instructor_class_attendence` WHERE  date = '$date' AND classname = '$class' AND instructor_name ='$name'");die;




        if (mysqli_num_rows($class_query) > 0) {
            while ($row_data = mysqli_fetch_assoc($class_query)) {
                if (!empty($row_data['cf_876']) && !empty($row_data['cf_874'])) {
                    $cf_876=$row_data['cf_876'];
                     $cf_872=$row_data['cf_872'];
                    // skip class start code
                    $selectstudentcount=mysqli_query($conn,"SELECT count(contactid) as totalstudents FROM `vtiger_contactscf` WHERE cf_872 = '$cf_872' AND cf_876 = '$cf_876'  AND cf_878='Active'");
                        while ($row_datastudent = mysqli_fetch_assoc($selectstudentcount)) {
                                 $totalstudentcount=$row_datastudent['totalstudents'];
                        }
                    if($totalstudentcount <= 0){
                        continue;
                    }
                    // skip class end code
                    $classname = $row_data['cf_876'] . " " . $row_data['cf_874'] . " Classes";
                    // if($row_data['cf_872'] == 'Burlington'){
                    // echo "SELECT * FROM `instructor_class_attendence` WHERE date = '$date' AND classname = '$classname' AND location = '".$row_data['cf_872']."' AND time = '".$row_data['cf_904']."' AND main_instructor_name = '".$row_data['cf_962']."'" ;
                    // }
                    // $extra_class_query = mysqli_query($conn,"SELECT * FROM `instructor_class_attendence` WHERE date = '$date' AND classname = '$classname' AND location = '".$row_data['cf_872']."' AND time = '".$row_data['cf_904']."' AND main_instructor_name = '".$row_data['cf_962']."'"  );
                    // if (mysqli_num_rows($extra_class_query) > 0) {
                    //     continue;
                    // }
                    $classlist['my_class'][] = array("classname" => $classname, "type" => $row_data['cf_876'], "location" => $row_data['cf_872'], "time" => $row_data['cf_904'], "dance_form" => $row_data['cf_874'], "main_instructor_name" => $row_data['cf_962'], "instructor_name" => $name);
                }
            }
        }
        if (mysqli_num_rows($others_class_query) > 0) {
            while ($row_data = mysqli_fetch_assoc($others_class_query)) {
                if ($row_data['cf_874'] == '') {
                    continue;
                }



                $classname = $row_data['cf_876'] . " " . $row_data['cf_874'] . " Classes";
                // echo "SELECT * FROM `instructor_class_attendence` WHERE date = '$date' AND instructor_name = '$name' AND classname = '$classname' AND location = '".$row_data['cf_872']."' AND time = '".$row_data['cf_904']."'";

                // $extra_class_query = mysqli_query($conn,"SELECT * FROM `instructor_class_attendence` WHERE date = '$date' AND instructor_name = '$name' AND classname = '$classname' AND location = '".$row_data['cf_872']."' AND time = '".$row_data['cf_904']."'"  );

                // if (mysqli_num_rows($extra_class_query) > 0) {
                // // Fetch each row as an associative array
                //     while ($row = mysqli_fetch_assoc($extra_class_query)) {
                //         // Print or use the row data here
                //         $classlist['my_class'][] = array("classname" => $classname, "type" => $row_data['cf_876'], "location" => $row_data['cf_872'], "time" => $row_data['cf_904']);
                //     }
                // }else{
                if (!empty($row_data['cf_876']) && !empty($row_data['cf_874']) && !empty($row_data['cf_962'])) {

                    $classlist['extra_class'][] = array("classname" => $classname, "type" => $row_data['cf_876'], "location" => $row_data['cf_872'], "time" => $row_data['cf_904'], "dance_form" => $row_data['cf_874'], "main_instructor_name" => $row_data['cf_962'], "instructor_name" => $name);
                }
                // }
            }
        }
        function sortByClassname($a, $b)
        {
            return strcmp($a['classname'], $b['classname']);
        }
        // function sortByClassname2($a, $b) {
        //     return strcmp($a['classname'], $b['classname']);
        // }

        // Sort the array of data by classname
        usort($classlist['my_class'], 'sortByClassname');
        usort($classlist['extra_class'], 'sortByClassname');
        $this->response($this->json($classlist), 200);
    }

    //Get Admin Class
    private function get_admin_class()
    {

        global $conn;
        $name = $_GET['name'];
        $where = '';
        if (isset($_GET['location'])) {
            $location = $_GET['location'];
            $where = "AND cf_872 = '$location'";
        }

        if (isset($_GET['time'])) {
            $time = $_GET['time'];
            $where = "AND cf_904 = '$time'";
        }
        // echo "SELECT * FROM `vtiger_contactscf` where 1 $where group by cf_872,cf_874,cf_876,cf_904,cf_962 order by cf_872 ASC";
        $data = file_get_contents("php://input");
        $data = json_decode($data, true);
        $classlist = array();
        $class_query = mysqli_query($conn, "SELECT * FROM `vtiger_contactscf` where 1 $where group by cf_872,cf_874,cf_876,cf_904,cf_962 order by cf_872 ASC");
        // $others_class_query = mysqli_query($conn, "SELECT * FROM `vtiger_contactscf` WHERE cf_962 != '$name' AND cf_972 != '$name' $where group by cf_874,cf_876");
        // print_r(mysqli_fetch_assoc($class_query));die;

        // echo "SELECT * FROM `vtiger_contactscf` where 1 $where group by cf_874,cf_876";
        if (mysqli_num_rows($class_query) > 0) {
            while ($row_data = mysqli_fetch_assoc($class_query)) {
                if (!empty($row_data['cf_876']) && !empty($row_data['cf_874']) && !empty($row_data['cf_962'])) {
                    $cf_872 = $row_data['cf_872'];
                    $cf_876 = $row_data['cf_876'];

                    // skip class start code
                    $selectstudentcount = mysqli_query($conn, "SELECT count(contactid) as totalstudents FROM `vtiger_contactscf` WHERE cf_872 = '$cf_872' AND cf_876 = '$cf_876' AND cf_878='Active'");
                    $totalstudentcount = 0;
                    if (mysqli_num_rows($selectstudentcount) > 0) {
                        $row_datastudent = mysqli_fetch_assoc($selectstudentcount);
                        $totalstudentcount = $row_datastudent['totalstudents'];
                    }

                    if ($totalstudentcount <= 0) {
                        continue;
                    }
                    // skip class end code
                    $classname = $row_data['cf_876'] . " " . $row_data['cf_874'] . " Classes";
                    $classlist['my_class'][] = array("classname" => $classname, "type" => $row_data['cf_876'], "location" => $row_data['cf_872'], "time" => $row_data['cf_904'], "dance_form" => $row_data['cf_874'], "instructor_name" => $row_data['cf_962']);
                }
            }
        }
        // if (mysqli_num_rows($others_class_query) > 0) {
        //     while ($row_data = mysqli_fetch_assoc($others_class_query)) {
        //         if($row_data['cf_874'] == '' ){
        //             continue;
        //         }
        //         $classname = $row_data['cf_876'] . " " . $row_data['cf_874'] . " Classes";

        //         $classlist['extra_class'][] = array("classname" => $classname, "type" => $row_data['cf_876'], "location" => $row_data['cf_872'], "time" => $row_data['cf_904']);
        //     }
        // }
        $this->response($this->json($classlist), 200);
    }

    //get location list
    private function get_location()
    {
        global $conn;
        $locations = [
            "Kitchener",
            "Cambridge",
            "Milton",
            "Guelph",
            "Woodstock",
            "Brantford",
            "London",
            "Burlington",
            "Kanata",
            "Vaudreuil-Dorion",
            "Stoney Creek",
            "Windsor"
        ];
        $this->response($this->json($locations), 200);
    }

    // get enrlloed student list
    private function get_student_list()
    {
        global $conn;
        $where = '';
        $name = $_GET['name'];
        if ($name) {
            $where = "AND cf_962 = '$name'";
        }
        $location = $_GET['location'];
        $type = $_GET['type'];
        $time = $_GET['time'];
        $danceform = $_GET['dance_form'];
        $instructor_name = $_GET['instructor_name'];
        $student = array();
        // echo "SELECT * FROM `vtiger_contactscf` WHERE cf_872 = '$location' AND cf_874 = '$danceform' AND cf_876 = '$type' AND cf_904='$time' AND cf_878='Active' AND cf_970!='yes' $where";
        //echo "SELECT * FROM `vtiger_contactscf` WHERE cf_872 = '$location' AND cf_876 = '$type' AND cf_904='$time' AND cf_878='Active'   $where";
        $class_query = mysqli_query($conn, "SELECT * FROM `vtiger_contactscf` WHERE cf_872 = '$location' AND cf_876 = '$type' AND cf_904='$time' AND cf_878='Active'   $where");
        if (mysqli_num_rows($class_query) > 0) {
            while ($row_data = mysqli_fetch_assoc($class_query)) {
                $user_details_query = mysqli_query($conn, "SELECT * FROM vtiger_contactdetails WHERE contactid= " . $row_data['contactid']);
                $user_details_data = mysqli_fetch_assoc($user_details_query);
                $user_name = $user_details_data['firstname'] . " " . $user_details_data['lastname'];
                $originalDate = $row_data['cf_950'];
                if ($originalDate) {
                    $newDate = date('M d, Y', strtotime($originalDate));
                } else {
                    $newDate = "";
                }

                $student[] = array('student' => $user_name, 'first_class' => $newDate, 'student_id' => $row_data['contactid']);
            }
        }
        // Custom comparison function to sort student array by name
        function compareByName($a, $b)
        {
            return strcmp($a['student'], $b['student']);
        }

        // Sort the $student array by name using the custom comparison function
        usort($student, 'compareByName');



        $this->response($this->json($student), 200);
    }

    private function get_inactive_student()
    {
        global $conn;
        $name = $_GET['name'];
        $location = $_GET['location'];
        $type = $_GET['type'];
        $time = $_GET['time'];
        $instructor_name = $_GET['instructor_name'];
        $student = array();
        // echo "SELECT * FROM `vtiger_contactscf` WHERE cf_962 = '$name' AND cf_872 = '$location' AND cf_876 = '$type' AND cf_878='Inactive'";
        $class_query = mysqli_query($conn, "SELECT * FROM `vtiger_contactscf` WHERE cf_962 = '$name' AND cf_872 = '$location' AND cf_876 = '$type' AND cf_904 = '$time'  AND cf_878='Inactive'");
        if (mysqli_num_rows($class_query) > 0) {
            while ($row_data = mysqli_fetch_assoc($class_query)) {
                $user_details_query = mysqli_query($conn, "SELECT * FROM vtiger_contactdetails WHERE contactid= " . $row_data['contactid']);
                $user_details_data = mysqli_fetch_assoc($user_details_query);
                $user_name = $user_details_data['firstname'] . " " . $user_details_data['lastname'];
                $originalDate = $row_data['cf_950'];
                if ($originalDate) {
                    $newDate = date('M d, Y', strtotime($originalDate));
                } else {
                    $newDate = "";
                }
                $student[] = array('student' => $user_name, 'first_class' => $newDate);
            }
        }
        function compareByNameInactive($a, $b)
        {
            return strcmp($a['student'], $b['student']);
        }

        // Sort the $student array by name using the custom comparison function
        usort($student, 'compareByNameInactive');
        $this->response($this->json($student), 200);
    }

    private function get_enrolled_student()
    {
        global $conn;
        // $name = $_GET['name'];
        $time = $_GET['time'];
        $where = '';

        if ($time) {
            $where = "AND (cf_904='' OR cf_904 = '$time')";
        }
        $location = $_GET['location'];
        $type = $_GET['type'];
        $danceform = $_GET['dance_form'];


        $student = array();
        //echo "SELECT * FROM `vtiger_contactscf` WHERE cf_872 = '$location' AND cf_876 = '$type' AND cf_874 = '$danceform'  AND cf_878='Active'  AND cf_962 = ''  $where";

        // echo "SELECT * FROM `vtiger_contactscf` WHERE cf_872 = '$location' AND cf_876 = '$type' AND cf_874 = '$danceform'  AND cf_878='Active' AND cf_970='yes' AND cf_962 = ''  $where";
        $class_query = mysqli_query($conn, "SELECT * FROM `vtiger_contactscf` WHERE cf_872 = '$location' AND cf_876 = '$type' AND cf_874 = '$danceform'  AND cf_878='Active'  AND cf_962 = ''  $where");
        // print_r(mysqli_fetch_assoc($class_query));die;get_student_list
        // echo "SELECT * FROM `vtiger_contactscf` WHERE cf_872 = '$location' AND cf_876 = '$type' AND cf_904 = '$time' AND cf_878='Active' AND cf_970='yes'  $where";
        if (mysqli_num_rows($class_query) > 0) {
            while ($row_data = mysqli_fetch_assoc($class_query)) {
                $user_details_query = mysqli_query($conn, "SELECT * FROM vtiger_contactdetails WHERE contactid= " . $row_data['contactid']);
                $user_details_data = mysqli_fetch_assoc($user_details_query);
                $user_name = $user_details_data['firstname'] . " " . $user_details_data['lastname'];
                $originalDate = $row_data['cf_950'];
                if ($originalDate) {
                    $newDate = date('M d, Y', strtotime($originalDate));
                } else {
                    $newDate = "";
                }
                $student[] = array('student' => $user_name, 'first_class' => $newDate, 'student_id' => $row_data['contactid']);
            }
        }
        function compareByNameNew($a, $b)
        {
            return strcmp($a['student'], $b['student']);
        }

        // Sort the $student array by name using the custom comparison function
        usort($student, 'compareByNameNew');
        $this->response($this->json($student), 200);
    }
    private function change_enrolled()
    {
        global $conn;

        $id = $_GET['id'];
        $instructor_name = $_GET['instructor_name'];
        $time = $_GET['time'];

        $student = array();
        // echo "SELECT * FROM `vtiger_contactscf` WHERE cf_962 = '$name' AND cf_872 = '$location' AND cf_876 = '$type','cf_878'='Active'";
        $class_query = mysqli_query($conn, "UPDATE `vtiger_contactscf` SET cf_970 = 'no', cf_962 = '$instructor_name',cf_904 = '$time' WHERE contactid = $id ");
        if ($class_query) {
            $this->response($this->json(array('status' => true)), 200);
        }
        $this->response($this->json(array('status' => false)), 200);
    }
    private function extra_class()
    {
        global $conn;
        $data = file_get_contents("php://input");
        $data = json_decode($data, true);

        $sql = "INSERT INTO vtiger_extraclass SET instructor='" . $data['instructor'] . "', class = '" . $data['class'] . "', reason = '" . $data['reason'] . "'";

        if (mysqli_query($conn, $sql)) {
            $others_class_query = mysqli_query($conn, "SELECT * FROM `vtiger_contactscf` WHERE cf_962 != '" . $data['instructor'] . "' AND cf_872='" . $data['location'] . "'");
            // print_r(mysqli_fetch_assoc($class_query));die;
            if (mysqli_num_rows($others_class_query) > 0) {
                while ($row_data = mysqli_fetch_assoc($others_class_query)) {
                    $classname = $row_data['cf_876'] . " " . $row_data['cf_874'] . " Classes";
                    if ($classname == $data['class']) {
                        $class_query = mysqli_query($conn, "UPDATE `vtiger_contactscf` SET cf_972 = '" . $data['instructor'] . "' WHERE contactid = '" . $row_data['contactid'] . "' ");
                    }
                }
            }
            $message = array('status' => true, "message" => "send read notifiy successfully");
        } else {
            $message = array('status' => false, "message" => "Error");
        }
        $this->response($this->json($message), 200);
    }
    private function upload_video()
    {

        global $conn;
        $video_title = $_POST['vtitle'];
        $location = $_POST['location'];
        $category = $_POST['category'];
        $time = $_POST['time'];
        $recorded_date = $_POST['recorded_date'];
        $days = $_POST['days'];
        $video_url = $_POST['element_name'];
        $instructor_name = $_POST['instructor_name'];
        $form_data = unserialize($_POST['form_data']);
        $path = '../portal/api/uploded_videos/' . $video_url;
        if (isset($_POST['location']) and $_FILES) {
            // print_r($_FILES);die;
            move_uploaded_file($_FILES["image"]["tmp_name"], $path);

            $sql = "INSERT INTO uploded_videos (video_title, video_url, location, days, time, uploaded_time, recorded_date, category,instructor_name) VALUES ('$video_title', '$video_url', '$location', '$days', '$time', NOW(), '$recorded_date', '$category','$instructor_name')";

            mysqli_query($conn, $sql);


            $res = array('status' => 'success', 'msg' => 'Video successfully uploaded.');
        } else {
            $res = array('status' => 'false', 'msg' => 'Video not successfully uploaded.');
        }

        $this->response($this->json($res), 200);
    }

    // all instructor list
    private function get_instructor()
    {
        global $conn;
        $data = file_get_contents("php://input");
        $post_data = json_decode($data, true);


        $match_details = mysqli_query($conn, "SELECT * FROM vtiger_users");
        while ($row = mysqli_fetch_assoc($match_details)) {
            // print_r($row);

            $role_details = mysqli_query($conn, "SELECT * FROM vtiger_user2role WHERE userid=" . $row['id']);
            $role = mysqli_fetch_assoc($role_details);

            $roleName = "";
            if ($role['roleid'] == "H6") {
                $instructorName[] = $row['first_name'] . " " . $row['last_name'];
            }
            // print_r($instructorName);


        }
        $res = array('status' => 'true', 'instructor' => $instructorName);
        $this->response($this->json($res), 200);
    }

    //attendance function 
    private function instructor_attendance()
    {
        global $conn;
        $data = file_get_contents("php://input");
        $data = json_decode($data, true);

        // $sql = "INSERT INTO viteger_extra_classes SET class_name='" . $data['class_name'] . "', location = '" . $data['location'] . "', time = '" . $data['time'] . "',type = '" . $data['type'] . "',reason = '" . $data['reason'] . "',instructor = '" . $data['instructor'] . "'";
        $class_attendence = "INSERT INTO instructor_class_attendence SET  date = '" . $data['date'] . "',instructor_name = '" . $data['instructor_name'] . "' ,main_instructor_name = '" . $data['main_instructor_name'] . "',classname = '" . $data['classname'] . "',reason = '" . $data['reason'] . "',location = '" . $data['location'] . "',classType = '" . $data['classType'] . "',time = '" . $data['time'] . "'";

        if (mysqli_query($conn, $class_attendence)) {
            $message = array('status' => true, "message" => "Attendance Added Successfully");
        } else {
            $message = array('status' => false, "message" => "error");
        }

        $this->response($this->json($message), 200);
    }
    //attendance function 
    private function student_attendance()
    {
        global $conn;
        $data = file_get_contents("php://input");
        $data = json_decode($data, true);

        // $studentids = explode(",", $data['student']);
        $studentids = $data['student'];


        if ($studentids) {
            foreach ($studentids as $studnetid) {
                $class_attendence = "INSERT INTO student_attendance SET  student_id = '" . $studnetid . "',instructor_name = '" . $data['instructor_name'] . "',classname = '" . $data['classname'] . "',location = '" . $data['location'] . "',classType = '" . $data['classType'] . "',danceForm = '" . $data['danceForm'] . "',classTime = '" . $data['classTime'] . "'";
                mysqli_query($conn, $class_attendence);
            }
            $status = true;
        } else {
            $status  = false;
        }

        // $sql = "INSERT INTO viteger_extra_classes SET class_name='" . $data['class_name'] . "', location = '" . $data['location'] . "', time = '" . $data['time'] . "',type = '" . $data['type'] . "',reason = '" . $data['reason'] . "',instructor = '" . $data['instructor'] . "'";



        $message = array('status' => $status, "message" => "Attendance Added Successfully");

        $this->response($this->json($message), 200);
    }


    private function get_instructor_attendance()
    {
        global $conn;
        $data = file_get_contents("php://input");
        $data = json_decode($data, true);

        // $sql = "SELECT * FROM instructor_class_attendence WHERE date = '" . $data['date']."' AND instructor_name = '" . $data['instructor_name'] . "' AND classname = '" . $data['classname'] . "' AND location = '" . $data['location'] . "'AND time = '" . $data['time'] . "'";
        $class_attendence = "SELECT * FROM instructor_class_attendence WHERE date = '" . $data['date'] . "' AND instructor_name = '" . $data['instructor_name'] . "' AND classname = '" . $data['classname'] . "' AND location = '" . $data['location'] . "'AND time = '" . $data['time'] . "'";
        $class_attendence = mysqli_query($conn, $class_attendence);

        if (mysqli_num_rows($class_attendence) > 0) {
            $message = array('status' => true);
        } else {
            $message = array('status' => false);
        }

        $this->response($this->json($message), 200);
    }

    private function instructor_cancel_attendance()
    {
        global $conn;
        $data = file_get_contents("php://input");
        $data = json_decode($data, true);


        $class_attendence = "SELECT * FROM instructor_class_attendence WHERE date = '" . $data['date'] . "' AND instructor_name = '" . $data['instructor_name'] . "' AND classname = '" . $data['classname'] . "' AND location = '" . $data['location'] . "'AND time = '" . $data['time'] . "'";
        $row = mysqli_query($conn, $class_attendence);
        if (mysqli_num_rows($row) > 0) {
            $datas = mysqli_fetch_assoc($row);
            $deleteQuery = "DELETE FROM instructor_class_attendence WHERE id=" . $datas['id'];
            mysqli_query($conn, $deleteQuery);
            $message = array('status' => true);
        } else {
            $message = array('status' => false);
        }

        $this->response($this->json($message), 200);
    }

    private function delete_users()
    {
        global $conn;
        $id = $_GET['user_id'];


        // $deleteQuery = "DELETE FROM vtiger_contactdetails WHERE id=$id";
        $user_details_query = mysqli_query($conn, "DELETE FROM vtiger_contactdetails WHERE contactid=$id");
        // $user_details_query = mysqli_query($conn, "DELETE * FROM vtiger_users WHERE id=$id");
        // $user_details_data = mysqli_fetch_assoc($user_details_query);
        // if ($user_details_data) {
        //     $this->response($this->json(array('status' => true, 'data' => $user_details_data)), 200);
        // }
        $this->response($this->json(array('status' => true)), 200);
    }
    private function delete_instructor()
    {
        global $conn;
        $id = $_GET['user_id'];

        $class_attendence = "SELECT * FROM vtiger_users WHERE id = '" . $id . "'";
        $row = mysqli_query($conn, $class_attendence);
        if (mysqli_num_rows($row) > 0) {
            $datas = mysqli_fetch_assoc($row);
            $user_details_query = mysqli_query($conn, "DELETE FROM vtiger_users WHERE id=$id");
            $status = true;
        } else {
            $status = false;
        }

        // $deleteQuery = "DELETE FROM vtiger_contactdetails WHERE id=$id";

        // $user_details_query = mysqli_query($conn, "DELETE * FROM vtiger_users WHERE id=$id");
        // $user_details_data = mysqli_fetch_assoc($user_details_query);
        // if ($user_details_data) {
        //     $this->response($this->json(array('status' => true, 'data' => $user_details_data)), 200);
        // }
        $this->response($this->json(array('status' => $status)), 200);
    }
    // private function delete_users_email()
    // {
    //     global $conn;
    //     $id = $_GET['user_email'];
    //     $class_attendence= "SELECT * FROM vtiger_users WHERE email = '" . $id."'";
    //     $row = mysqli_query($conn, $class_attendence);
    //     if(mysqli_num_rows($row) > 0){
    //         $datas = mysqli_fetch_assoc($row);
    //         $user_details_query = mysqli_query($conn, "DELETE FROM vtiger_contactdetails WHERE contactid=$date");
    //     }
    //     // $deleteQuery = "DELETE FROM vtiger_contactdetails WHERE id=$id";

    //     // $user_details_query = mysqli_query($conn, "DELETE * FROM vtiger_users WHERE id=$id");
    //     // $user_details_data = mysqli_fetch_assoc($user_details_query);
    //     // if ($user_details_data) {
    //     //     $this->response($this->json(array('status' => true, 'data' => $user_details_data)), 200);
    //     // }
    //     $this->response($this->json(array('status' => true)), 200);


    // }
    //attendance function 

    //savedevicetoken

    private function device_token()
    {
        global $conn;

        $data = file_get_contents("php://input");
        $token = json_decode($data, true);

        $user_id = mysqli_real_escape_string($conn, $token['user_id']);
        $username = mysqli_real_escape_string($conn, $token['user_name']);
        $device_token = mysqli_real_escape_string($conn, $token['device_token']);
        $type = mysqli_real_escape_string($conn, $token['type']);

        if ($type == 'ios') {
            $this->firebase($user_id, $device_token);
        }

        // Check if user_id exists
        $check_sql = "SELECT COUNT(*) AS count FROM usermobile_devicetoken WHERE user_id = '$user_id'";
        $check_result = mysqli_query($conn, $check_sql);
        $row = mysqli_fetch_assoc($check_result);

        if ($row['count'] > 0) {
            // If user_id exists, update the record
            $update_sql = "
                UPDATE usermobile_devicetoken
                SET username = '$username', device_token = '$device_token', date = NOW()
                WHERE user_id = '$user_id'
            ";

            if (mysqli_query($conn, $update_sql)) {
                $message = array('status' => true, "message" => "Device token updated successfully");
            } else {
                $message = array('status' => false, "message" => "Error updating device token");
            }
        } else {
            // If user_id does not exist, insert a new record
            $insert_sql = "
                INSERT INTO usermobile_devicetoken (user_id, username, device_token, date)
                VALUES ('$user_id', '$username', '$device_token', NOW())
            ";

            if (mysqli_query($conn, $insert_sql)) {
                $message = array('status' => true, "message" => "Device token saved successfully");
            } else {
                $message = array('status' => false, "message" => "Error saving device token");
            }
        }

        $this->response($this->json($message), 200);
    }

    private function delete_token()
    {
        global $conn;
        $user_id = $_GET['user_id'];

        // If user_id exists, update the record
        $update_sql = "
                UPDATE usermobile_devicetoken
                SET device_token = ''
                WHERE user_id = '$user_id'
            ";

        if (mysqli_query($conn, $update_sql)) {
            $message = array('status' => true, "message" => "Device token delete successfully");
        } else {
            $message = array('status' => false, "message" => "Error deleteing device token");
        }

        $this->response($this->json($message), 200);
    }

    public function firebase($user_id, $token)
    {

        $serviceAccountPath = __DIR__ . '/g9-bhangra-academy-25e09-firebase-adminsdk-4a9rj-95d3e71e7a.json';

        $factory = (new Factory)
            ->withServiceAccount($serviceAccountPath)
            ->withDatabaseUri('https://g9-bhangra-academy-25e09-default-rtdb.firebaseio.com/');

        $database = $factory->createDatabase();

        // Example: Data to insert or update
        $newUserData = [
            'user_id' => $user_id,
            'token' => $token,
        ];

        try {
            // Reference to the 'users' node
            $reference = $database->getReference('device_tokens');

            // Get all users
            $snapshot = $reference->getSnapshot();
            $users = $snapshot->getValue();

            $userKeyToUpdate = null;

            // Check if a user with the same email already exists
            if ($users) {
                foreach ($users as $key => $user) {
                    if ($user['user_id'] === $newUserData['user_id']) {
                        $userKeyToUpdate = $key;
                        break;
                    }
                }
            }

            if ($userKeyToUpdate) {
                // Update existing user's data
                $reference->getChild($userKeyToUpdate)->update($newUserData);
                $message = 'User with email ' . $newUserData['user_id'] . ' updated.' . PHP_EOL;
            } else {
                // Insert new user data
                $newUserReference = $reference->push($newUserData);
                $message = 'New user created with key: ' . $newUserReference->getKey() . PHP_EOL;
            }

            // Optional: Retrieve and print the data to verify insertion or update
            $updatedSnapshot = $reference->getSnapshot();
            $updatedUsers = $updatedSnapshot->getValue();
            return $message;
        } catch (DatabaseException $e) {
            $message = 'Error: ' . $e->getMessage();
            return $message;
        }
    }





    private function json($data)
    {
        if (is_array($data)) {
            return json_encode($data);
        }
    }
}
$api = new API;
$api->processApi();
