import 'react-native-gesture-handler';
import React, { useEffect } from 'react';
import {
  StatusBar,
  SafeAreaView,
} from 'react-native';
import { NavigationContainer } from '@react-navigation/native';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { createDrawerNavigator } from '@react-navigation/drawer';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { GestureHandlerRootView } from 'react-native-gesture-handler';
import Toast from 'react-native-toast-message';
import messaging from '@react-native-firebase/messaging';

// Screens
import Login from './src/Screens/Login/Login';
import SignUp from './src/Screens/SignUp/SignUp';
import HomeScreen from './src/Screens/HomeScreen/HomeScreen';
import StudentHomeScreen from './src/Screens/StudentHomeScreen/StudentHomeScreen';
import MyProfile from './src/Screens/MyProfile/MyProfile';
import ChangePass from './src/Screens/ChangePass/ChangePass';
import Aboutus from './src/Screens/Aboutus/Aboutus';
import Notification from './src/Screens/Notification/Notification';
import EditProfile from './src/Screens/EditProfile/EditProfile';
import StudentDanceClass from './src/Screens/StudentHomeScreen/StudentDanceClass';
import AdminHome from './src/Screens/Admin/AdminHome';
import Dashboard from './src/Screens/Dashboard/Dashboard';
import DanceClass from './src/Screens/DanceClass/DanceClass';
import InsNotification from './src/Screens/Dashboard/InsNotification';
import AdminClass from './src/Screens/Admin/AdminClass';
import AdminNotifications from './src/Screens/Admin/AdminNotifications';
import AllNotification from './src/Screens/StudentHomeScreen/AllNotification';
import MessageRead from './src/Screens/StudentHomeScreen/MessageRead';
import InsMessage from './src/Screens/Dashboard/InsMessage';
import AdminMessageRead from './src/Screens/Admin/AdminMessageRead';

const Stack = createNativeStackNavigator();
const Drawer = createDrawerNavigator();

const MainStack = () => {
  return (
    <Stack.Navigator screenOptions={{ headerShown: false }}>
      <Stack.Screen name="Login" component={Login} />
      <Stack.Screen name="SignUp" component={SignUp} />
      <Stack.Screen name="StudentHomeScreen" component={StudentHomeScreen} />
      <Stack.Screen name="HomeScreen" component={HomeScreen} />
      <Stack.Screen name="Notification" component={Notification} />
      <Stack.Screen name="EditProfile" component={EditProfile} />
      <Stack.Screen name="StudentDanceClass" component={StudentDanceClass} />
      <Stack.Screen name="AdminHome" component={AdminHome} />
      <Stack.Screen name="Dashboard" component={Dashboard} />
      <Stack.Screen name="DanceClass" component={DanceClass} />
      <Stack.Screen name="InsNotification" component={InsNotification} />
      <Stack.Screen name="AdminClass" component={AdminClass} />
      <Stack.Screen name="AdminNotifications" component={AdminNotifications} />
      <Stack.Screen name="AllNotification" component={AllNotification} />
      <Stack.Screen name="MessageRead" component={MessageRead} />
      <Stack.Screen name="InsMessage" component={InsMessage} />
      <Stack.Screen name="AdminMessageRead" component={AdminMessageRead} />
    </Stack.Navigator>
  );
};

const App = () => {
  useEffect(() => {
    const getDeviceToken = async () => {
      try {
        const token = await messaging().getToken();
        console.log('App: Device token is : ', token);
      } catch (error) {
        console.log('App: Error getting token:', error);
      }
    };
    getDeviceToken();
  }, []);

  return (
    <GestureHandlerRootView style={{ flex: 1 }}>
      <SafeAreaProvider>
        <StatusBar
          backgroundColor="#000000"
          barStyle="light-content"
          translucent={false}
        />
        <NavigationContainer>
          <SafeAreaView style={{ flex: 1, backgroundColor: '#000000' }}>
            <Drawer.Navigator
              initialRouteName="MainStack"
              screenOptions={{
                headerShown: false,
                drawerStyle: {
                  backgroundColor: '#28282B',
                  width: 300,
                },
                drawerActiveBackgroundColor: 'orange',
                drawerActiveTintColor: 'black',
                drawerInactiveTintColor: 'white',
              }}
            >
              <Drawer.Screen 
                name="MainStack" 
                component={MainStack} 
                options={{ drawerItemStyle: { display: 'none' } }}
              />
              <Drawer.Screen name="Home" component={HomeScreen} />
              <Drawer.Screen name="My Profile" component={MyProfile} />
              <Drawer.Screen name="Change Password" component={ChangePass} />
              <Drawer.Screen name="About Us" component={Aboutus} />
            </Drawer.Navigator>
            <Toast />
          </SafeAreaView>
        </NavigationContainer>
      </SafeAreaProvider>
    </GestureHandlerRootView>
  );
};

export default App;
