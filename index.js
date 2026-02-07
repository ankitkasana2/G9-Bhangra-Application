/**
 * @format
 */

console.log('Index.js execution started');
import 'react-native-gesture-handler';
import {Alert, AppRegistry, PermissionsAndroid, Platform} from 'react-native';
import App from './App';
import {name as appName} from './app.json';
import messaging from '@react-native-firebase/messaging';
import PushNotification from 'react-native-push-notification';

// Polyfill for ViewPropTypes (required for older libraries)
if (!global.ViewPropTypes) {
  global.ViewPropTypes = require('deprecated-react-native-prop-types').ViewPropTypes;
}

// Request permission (iOS only)
async function requestUserPermission() {
  const authorizationStatus = await messaging().requestPermission();
  if (authorizationStatus) {
    console.log('Permission status:', authorizationStatus);
  }
}

async function requestAndroidNotificationPermission() {
  if (Platform.OS === 'android' && Platform.Version >= 33) {
    try {
      const granted = await PermissionsAndroid.request(
        PermissionsAndroid.PERMISSIONS.POST_NOTIFICATIONS,
        {
          title: 'Notification Permission',
          message: 'This app would like to send you notifications',
          buttonPositive: 'Allow',
          buttonNegative: 'Deny',
        },
      );

      console.log('Notification permission:', granted);

      return granted === PermissionsAndroid.RESULTS.GRANTED;
    } catch (err) {
      console.warn(err);
      return false;
    }
  } else {
    // Android 12 and below → Always allowed
    console.log('Notification permission auto-granted on Android < 13');
    return true;
  }
}

// Handle foreground messages
messaging().onMessage(async remoteMessage => {
  console.log('A new FCM message arrived!', JSON.stringify(remoteMessage));

  const {title, body} = remoteMessage.notification;

  // Alert.alert(title, body);
  PushNotification.createChannel(
    {
      channelId: 'channelid',
      channelName: 'Default Notification Channel',
      channelDescription: 'Channel for default app notifications',
      importance: 4,
      vibrate: true,
    },
    created => console.log(`createChannel returned '${created}'`),
  );

  PushNotification.localNotification({
    channelId: 'channelid',
    title: title,
    message: body,
    importance: 'high',
    priority: 'high',
  });
});

// Handle background messages
messaging().setBackgroundMessageHandler(async remoteMessage => {
  console.log(
    'Message handled in the background!',
    JSON.stringify(remoteMessage),
  );
});

// Handle notification opened app
messaging().onNotificationOpenedApp(remoteMessage => {
  console.log(
    'Notification caused app to open from background state:',
    JSON.stringify(remoteMessage),
  );
});

// Handle initial notification (app launched from quit state)
messaging()
  .getInitialNotification()
  .then(remoteMessage => {
    if (remoteMessage) {
      console.log(
        'Notification caused app to open from quit state:',
        JSON.stringify(remoteMessage),
      );
    }
  });

// Call the function to request permissions
requestUserPermission();
requestAndroidNotificationPermission();

AppRegistry.registerComponent(appName, () => App);
