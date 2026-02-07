import 'react-native-gesture-handler';
import React, { useEffect } from 'react';
import {
  StyleSheet,
  View,
  Text,
  Image,
  TouchableOpacity,
  StatusBar,
} from 'react-native';
import { NavigationContainer, useNavigation } from '@react-navigation/native';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import {
  createDrawerNavigator,
  DrawerContentScrollView,
  DrawerItemList,
} from '@react-navigation/drawer';
import { SafeAreaProvider, SafeAreaView } from 'react-native-safe-area-context';

import Login from './src/Screens/Login/Login';
import HomeScreen from './src/Screens/HomeScreen/HomeScreen';
import MyProfile from './src/Screens/MyProfile/MyProfile';
import SignUp from './src/Screens/SignUp/SignUp';
import Dashboard from './src/Screens/Dashboard/Dashboard';
import DanceClass from './src/Screens/DanceClass/DanceClass';
import StudentHomeScreen from './src/Screens/StudentHomeScreen/StudentHomeScreen';
import StudentDanceClass from './src/Screens/StudentHomeScreen/StudentDanceClass';
import ClassCancel from './src/Screens/StudentHomeScreen/ClassCancel';
import AllNotification from './src/Screens/StudentHomeScreen/AllNotification';
import MessageRead from './src/Screens/StudentHomeScreen/MessageRead';
import AdminHome from './src/Screens/Admin/AdminHome';
import InsNotification from './src/Screens/Dashboard/InsNotification';
import InsMessage from './src/Screens/Dashboard/InsMessage';
import AdminClass from './src/Screens/Admin/AdminClass';
import AdminNotifications from './src/Screens/Admin/AdminNotifications';
import AdminMessageRead from './src/Screens/Admin/AdminMessageRead';
import Toast from 'react-native-toast-message';
import ExtraClassAdd from './src/Screens/DanceClass/ExtraClassAdd';
import messaging from '@react-native-firebase/messaging';
import AsyncStorage from '@react-native-async-storage/async-storage';

const Drawer = createDrawerNavigator();
const Stack = createNativeStackNavigator();

const Coustom = props => {
  const navigation = useNavigation();

  const clearStorage = async () => {
    try {
      await AsyncStorage.clear();
      console.log('AsyncStorage successfully cleared!');
    } catch (error) {
      console.error('Failed to clear AsyncStorage:', error);
    }
  };

  const handleLogout = () => {
    clearStorage();
    navigation.navigate('main', { screen: 'Login' });
    Toast.show({
      type: 'success',
      text1: 'Logout',
      visibilityTime: 2000,
      autoHide: true,
      position: 'bottom',
    });
  };

  return (
    <View style={{ flex: 1 }}>
      <DrawerContentScrollView
        {...props}
        contentContainerStyle={{ backgroundColor: '#28282B', marginTop: 30 }}>
        <TouchableOpacity>
          <View
            style={{
              flexDirection: 'column',
              justifyContent: 'center',
              alignItems: 'center',
            }}>
            <Image
              source={require('./Assets/Image/Logo1.png')}
              style={{ height: 80, width: 130, margin: 10 }}
            />
            <Text style={{ fontSize: 15, fontWeight: '800', color: 'orange' }}>
              G9 Bhangra Academy
            </Text>
          </View>
        </TouchableOpacity>
        <View style={{ flex: 1, backgroundColor: '#28282B', marginTop: 20 }}>
          <DrawerItemList {...props} />
          <TouchableOpacity onPress={handleLogout}>
            <View
              style={{
                flexDirection: 'row',
                alignItems: 'center',
              }}>
              <Image
                source={require('./Assets/Image/logout.jpg')}
                style={{ height: 25, width: 25, borderRadius: 50, margin: 20 }}
              />
              <Text style={{ fontSize: 15, fontWeight: '800', color: 'white' }}>
                Logout
              </Text>
            </View>
          </TouchableOpacity>
        </View>
      </DrawerContentScrollView>
    </View>
  );
};

const MyStack = () => {
  return (
    <Stack.Navigator
      initialRouteName="Login"
      screenOptions={{ headerShown: false }}>
      <Stack.Screen name="HomeScreen" component={HomeScreen} />
      <Stack.Screen name="Login" component={Login} />
      <Stack.Screen name="MyProfile" component={MyProfile} />
      <Stack.Screen name="SignUp" component={SignUp} />
      <Stack.Screen name="Dashboard" component={Dashboard} />
      <Stack.Screen name="DanceClass" component={DanceClass} />
      <Stack.Screen name="StudentHomeScreen" component={StudentHomeScreen} />
      <Stack.Screen name="StudentDanceClass" component={StudentDanceClass} />
      <Stack.Screen name="ClassCancel" component={ClassCancel} />
      <Stack.Screen name="AllNotification" component={AllNotification} />
      <Stack.Screen name="MessageRead" component={MessageRead} />
      <Stack.Screen name="InsNotification" component={InsNotification} />
      <Stack.Screen name="InsMessage" component={InsMessage} />
      <Stack.Screen name="AdminHome" component={AdminHome} />
      <Stack.Screen name="AdminClass" component={AdminClass} />
      <Stack.Screen name="AdminNotifications" component={AdminNotifications} />
      <Stack.Screen name="AdminMessageRead" component={AdminMessageRead} />
      <Stack.Screen name="ExtraClassAdd" component={ExtraClassAdd} />
    </Stack.Navigator>
  );
};

const App = () => {
  useEffect(() => {
    getDeviceToken();
  }, []);

  const getDeviceToken = async () => {
    const token = await messaging().getToken();
    console.log('Device token is : ', token);
  };

  useEffect(() => {
    const unsubscribe = messaging().onMessage(async remoteMessage => {
      console.log(remoteMessage);
    });
    return unsubscribe;
  }, []);

  // return (
  //   <SafeAreaProvider>
  //     <SafeAreaView style={{ flex: 1, backgroundColor: '#000000' }}>
  //       <NavigationContainer>
  //         <StatusBar
  //           backgroundColor="#000000"
  //           barStyle="light-content"
  //           translucent={false}
  //         />
  //         <Drawer.Navigator
  //           initialRouteName="HomeScreen"
  //           drawerContent={props => <Coustom {...props} />}
  //           screenOptions={{
  //             drawerStyle: {
  //               backgroundColor: '#28282B',
  //               width: 300,
  //             },
  //             headerShown: false,
  //             drawerActiveBackgroundColor: 'orange',
  //             drawerActiveTintColor: 'black',
  //             drawerInactiveTintColor: 'white',
  //             drawerLabelStyle: {
  //               marginLeft: -10,
  //             },
  //           }}>
  //           <Drawer.Screen
  //             name="main"
  //             component={MyStack}
  //             options={{
  //               drawerItemStyle: { height: 0 }, // hide from drawer
  //               drawerIcon: () => (
  //                 <Image
  //                   source={require('./Assets/Image/house.png')}
  //                   style={{ height: 25, width: 25 }}
  //                 />
  //               ),
  //             }}
  //           />
  //           <Drawer.Screen
  //             name="MyProfile"
  //             component={MyProfile}
  //             options={{
  //               drawerIcon: () => (
  //                 <Image
  //                   source={require('./Assets/Image/profile1.png')}
  //                   style={{ height: 25, width: 25, borderRadius: 50 }}
  //                 />
  //               ),
  //             }}
  //           />
  //         </Drawer.Navigator>
  //         <Toast />
  //       </NavigationContainer>
  //     </SafeAreaView>
  //   </SafeAreaProvider>
  // );
  return (
  <SafeAreaProvider>
    <StatusBar
      backgroundColor="#000000"
      barStyle="light-content"
      translucent={false}
    />
    <NavigationContainer>
      <SafeAreaView style={{ flex: 1, backgroundColor: '#000000' }}>
        <Drawer.Navigator
          initialRouteName="HomeScreen"
          drawerContent={props => <Coustom {...props} />}
          screenOptions={{
            headerShown: false,
            statusBarTranslucent: false,
            drawerStyle: {
              backgroundColor: '#28282B',
              width: 300,
            },
            drawerActiveBackgroundColor: 'orange',
            drawerActiveTintColor: 'black',
            drawerInactiveTintColor: 'white',
            drawerLabelStyle: {
              marginLeft: -10,
            },
          }}
        >
          <Drawer.Screen
            name="main"
            component={MyStack}
            options={{
              drawerItemStyle: { height: 0 }, // Hide in drawer
              drawerIcon: () => (
                <Image
                  source={require('./Assets/Image/house.png')}
                  style={{ height: 25, width: 25 }}
                />
              ),
            }}
          />
          <Drawer.Screen
            name="MyProfile"
            component={MyProfile}
            options={{
              drawerIcon: () => (
                <Image
                  source={require('./Assets/Image/profile1.png')}
                  style={{ height: 25, width: 25, borderRadius: 50 }}
                />
              ),
            }}
          />
        </Drawer.Navigator>
        <Toast />
      </SafeAreaView>
    </NavigationContainer>
  </SafeAreaProvider>
);

};

const styles = StyleSheet.create({
  sideMenuProfileIcon: {
    resizeMode: 'center',
    width: 100,
    height: 100,
    borderRadius: 50,
    alignSelf: 'center',
  },
});

export default App;
