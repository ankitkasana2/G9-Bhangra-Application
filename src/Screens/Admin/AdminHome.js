/* eslint-disable prettier/prettier */
import React, {useCallback,useEffect, useState} from 'react';
import {
  Image,
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
  Button,
  FlatList,
  Alert,
  Platform,
  RefreshControl,
} from 'react-native';
import {Dropdown} from 'react-native-element-dropdown';
import DatePicker from 'react-native-date-picker';
import AsyncStorage from '@react-native-async-storage/async-storage';
import DeviceInfo from 'react-native-device-info';
import messaging from '@react-native-firebase/messaging';



export default function AdminHome({navigation, route}) {
  const [data, setData] = useState('');
  const [date, setDate] = useState(new Date());
  const [open, setOpen] = useState(false);
  const [cal, setCal] = useState(true);
  const [admindata, setAdmindata] = useState('');
  const [adminclasslist, setAdminclasslist] = useState([]);
  const [insclasslist2, setInsclasslist2] = useState([]);
  const [alllocation, setAlllocation] = useState([]);
  const [allnotification, setAllnotification] = useState(0);
  const [refreshing, setRefreshing] = useState(false);
  const [refreshed, setRefreshed] = useState(false);

  const [deviceToken, setDeviceToken]= useState('');


  const filter = [
    {label: 'KITCHENER', value: 'KITCHENER'},
    {label: 'CAMBRIDGE', value: 'CAMBRIDGE'},
    {label: 'LONDON', value: 'LONDON'},
    {label: 'GUELPH', value: 'GUELPH'},
    {label: 'BRANTFORD', value: 'BRANTFORD'},
    {label: 'WOODSTOCK', value: 'WOODSTOCK'},
    {label: 'BURLINGTON', value: 'BURLINGTON'},
    {label: 'MILTON', value: 'MILTON'},
    {label: 'KANATA', value: 'KANATA'},
    {label: 'VAUDREUIL-DORION', value: 'VAUDREUIL-DORION'},
    {label: 'STONEY CREEK', value: 'STONEY CREEK'},
    {label: 'WINDSOR', value: 'WINDSOR'},
  ];

  userInfoData = async () => {
    const admindata = await route.params.data;
    await AsyncStorage.setItem('role', admindata.role);
    await AsyncStorage.setItem('id', admindata.user_id);
    console.log(admindata.user_id);
    console.log(admindata.role);
    setAdmindata(admindata);
  };

  useEffect(() => {
    userInfoData();

    getAdminClassList();
    // getalllocation();
    getallNotification();
    getDeviceToken();

    setTimeout(() => {
     
      getFCMToken()
    }, 2000);

  }, [allnotification]);

  const getFCMToken = async () => {
    const fcmToken = await messaging().getToken();
    if (fcmToken) {
        console.log('FCM Token:', fcmToken);
        setDeviceToken(fcmToken);
        saveDeviceToken(fcmToken);
    } else {
        console.log('Failed to get FCM token');
    }
};

  const getDeviceToken = ()=>{
    const token = DeviceInfo.getDeviceToken();
    // const tokenid = DeviceInfo.getDevice();
    console.log("device token is here : ",token);
    // setDeviceToken(token);
  }

  const saveDeviceToken =async (token)=>{

    await fetch(`https://www.sales.g9media.ca/mobile_api/device_token`,{
        method:'POST',
        headers:{
          Accept:'application/json',
          "Content-Type":'application/json'
        },
        body:JSON.stringify({
          user_id:admindata.user_id,
          device_token: token,
          user_name:admindata.name,
          type:"ios"
        })
      }).then(response =>response.json())
        .then((result=>{
          
          if(result.status){
            console.log("Device Token is save successfully");
            // console.log("thsi is result here",JSON.stringify(result));
          }
          else{
            console.log("Device token is not save successfully");
          }
  
        }))
        .catch(e=>console.log("errror : ",e))
    }

  useEffect(() => {
    // Refresh the screen when the refreshed state changes
    const unsubscribe = navigation.addListener('focus', () => {
      if (refreshed) {
        getallNotification();
        // Alert.alert("Home Screen refreshed");
      }
    });

    return unsubscribe;
  }, [navigation, refreshed]);

  const handleBackFromNotification = useCallback(() => {
    setRefreshed(true); // Trigger refresh when coming back from notification
  }, []);

  
  useEffect(() => {
    navigation.addListener('focus', handleBackFromNotification);
    return () => {
      navigation.removeListener('focus', handleBackFromNotification);
    };
  }, [navigation, handleBackFromNotification]);

  // console.log(admindata.user_id);
  //get admin class list api
  const getAdminClassList = async () => {
    try {
      const response = await fetch(
        `https://www.sales.g9media.ca/mobile_api/get_admin_class`,
        {
          method: 'GET',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
          },
        },
      );
      const json = await response.json();
      setAdminclasslist(json.my_class);
      // setInsclasslist2(json.extra_class);
    } catch (error) {
      console.error('Error fetching data:', error);
    }
  };

  //location based search admin class list
  const handleDropdownChange = async selectedItem => {
    setData(selectedItem.label);
    try {
      const response = await fetch(
        `https://www.sales.g9media.ca/mobile_api/get_admin_class?location=${selectedItem.value}`,
        {
          method: 'GET',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
          },
        },
      );

      const json = await response.json();
      console.log(JSON.stringify(json));
      setAdminclasslist(json.my_class);
      // setInsclasslist2(json.extra_class);
    } catch (error) {
      console.error('Error fetching data:', error);
    }
  };

  //get all location
  const getalllocation = async () => {
    try {
      await fetch(`https://www.sales.g9media.ca/mobile_api/get_location`, {
        method: 'GET',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
        },
      })
        .then(response => response.json())
        .then(json => {
          // console.log(JSON.stringify(json));
          setAlllocation(json);
        })
        .catch(error => console.log('error', error));
    } catch (error) {
      console.log('eror', error);
    }
  };
  // console.log("all location: ",alllocation);

  //get all notification
  const getallNotification = async () => {
    try {
      await fetch(
        `https://www.sales.g9media.ca/mobile_api/admin_total_notification`,
        {
          method: 'GET',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
          },
        },
      )
        .then(response => response.json())
        .then(json => {
          // console.log(JSON.stringify(json));
          setAllnotification(json.total);
        })
        .catch(error => console.log('error ', error));
    } catch (error) {
      console.log('eror', error);
    }
  };
  // console.log(allnotification);

  const searchtime = async time => {
    try {
      const formattedTime = time.replace(/\u202F/g, ' ');

      // console.log(time);
      // console.log(`https://www.sales.g9media.ca/mobile_api/get_admin_class?time=${time}`);

      const response = await fetch(
        `https://www.sales.g9media.ca/mobile_api/get_admin_class?time=${formattedTime}`,
        {
          method: 'GET',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
          },
        },
      );
      const json = await response.json();
      console.log("admin search time : ",JSON.stringify(json));
      setAdminclasslist(json.my_class);
    } catch (eror) {
      console.log('eror', eror);
    }
  };

  const onRefresh = () => {
    setData('');
    setCal(true);
    setRefreshing(true);
    getAdminClassList();
    getallNotification();
    // Perform any necessary actions to reload data
    // For example, fetch new data from an API

    // Simulate an asynchronous task (e.g., fetching data from an API)
    setTimeout(() => {
      // After the task is done, set refreshing to false to stop the loader
      setRefreshing(false);
    }, 2000); // Simulating a delay of 2 seconds
  };

  return (
    <View
      style={{
        flex: 1,
        backgroundColor: Platform.OS == 'ios' ? '#bfbdbd' : '#28282b',
      }}>
      <View
        style={{
          backgroundColor: '#3d3e40',
          marginTop: Platform.OS == 'ios' ? 57 : '',
        }}>
        <View style={styles.topview}>
          <TouchableOpacity onPress={() => navigation.openDrawer()}>
            <Image
              style={{
                width: 24,
                height: 24,
                tintColor: 'orange',
                marginLeft: 13,
              }}
              source={require('../../../Assets/Image/menuicon.png')}
            />
          </TouchableOpacity>
          <Text style={styles.maintext}>ADMIN</Text>
          <View>
            <TouchableOpacity
              onPress={() =>
                navigation.navigate('AdminNotifications', {
                  id: admindata.user_id,
                })
              }>
              <Image
                style={{
                  width: 28,
                  height: 28,
                  marginRight: 15,
                  top: 5,
                  right: 5,
                }}
                source={require('../../../Assets/Image/bell.png')}
              />
              <View style={{
                backgroundColor: 'red',
                borderRadius:50,
                width: 25,
            
                top: -25,
                left: 10,
                
                
              }}>
              <Text style={styles.show}>{allnotification}</Text>
              </View>
            </TouchableOpacity>
          </View>
        </View>
      </View>

      <View style={{flex: 1, backgroundColor: '#28282b'}}>
        <View
          style={{
            flexDirection: 'row',
            justifyContent: 'space-between',
            alignItems: 'center',
            backgroundColor: '#28282B',
            paddingHorizontal: 12,
            marginTop: 24,
          }}>
          <Dropdown
            style={styles.dropdown}
            placeholderStyle={styles.placeholderStyle}
            selectedTextStyle={styles.selectedTextStyle}
            inputSearchStyle={{backgroundColor: '#3d3e40', borderRadius: 8}}
            data={filter}
            maxHeight={300}
            labelField="label"
            valueField="value"
            placeholder="Search by Location"
            value={data}
            itemContainerStyle={{
              backgroundColor: '#3d3e40',
              borderRadius: 8,
              borderWidth: 0.1,
              margin: 5,
              alignItems: 'center',
              borderColor: 'white',
              shadowOpacity: 0.1,
              shadowRadius: 8,
            }}
            itemTextStyle={{
              color: 'white',
              fontSize: 15,
              alignSelf: 'center',
              fontWeight: 'bold',
            }}
            activeColor="#f5bd22"
            onChange={handleDropdownChange}
          />

          <TouchableOpacity
            style={{
              height: 43,
              borderRadius: 8,
              shadowColor: '#3d3e40',
              shadowOffset: {width: 8, height: 8},
              shadowOpacity: 0.5,
              shadowRadius: 8,
              elevation: 8,
              width: '40%',
              borderWidth: 1,
              borderColor: 'white',
              backgroundColor: '#3d3e40',
              justifyContent: 'center',
              alignItems: 'center',
            }}
            onPress={() => setOpen(true)}>
            {cal ? (
              <Text
                style={{
                  color: 'white',
                  fontSize: 14,
                  alignSelf: 'center',
                }}>
                Search Time
              </Text>
            ) : (
              <Text
                style={{
                  color: 'white',
                  fontSize: 14,
                  alignSelf: 'center',
                }}>
                {date.toLocaleTimeString([], {
                  hour: '2-digit',
                  minute: '2-digit',
                  hour12: true,
                })}
              </Text>
            )}
          </TouchableOpacity>
          <DatePicker
            modal
            mode="time"
            open={open}
            date={date}
            onConfirm={async date => {
              setOpen(false);
              setCal(false);
              setDate(date);
              const timeString = date.toLocaleTimeString([], {
                hour: '2-digit',
                minute: '2-digit',
                hour12: true,
              }); // Format time with AM/PM
              await searchtime(timeString);
            }}
            onCancel={() => {
              setOpen(false);
            }}
          />
        </View>
        <ScrollView
          style={{flex: 1}}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={onRefresh}
              colors={['orange', 'orange', 'orange']}
              tintColor={"orange"}
            />
          }>
          <View style={{backgroundColor: '#28282B', width: '100%'}}>
            <FlatList
              data={adminclasslist}
              renderItem={({item}) => {
                return (
                  <TouchableOpacity
                    onPress={() =>
                      navigation.navigate('AdminClass', {
                        insname: admindata.name,
                        id: admindata.user_id,
                        name: item.classname,
                        location: item.location,
                        time: item.time,
                        type: item.type,
                        dance_form: item.dance_form,
                        instructorName: item.instructor_name,
                      })
                    }>
                    <View
                      style={{
                        width: '95%',
                        minHeight: 100,
                        backgroundColor: '#3d3e40',
                        margin: 10,
                        borderRadius: 10,
                        justifyContent: 'center',
                        alignItems: 'center',
                        shadowColor: 'black',
                        shadowOffset: {width: 0, height: 2},
                        shadowOpacity: 0.3,
                        shadowRadius: 4,
                        elevation: 5,
                      }}>
                      <Text
                        style={{
                          color: 'orange',
                          fontSize: 18,
                          margin: 10,
                          textAlign: 'center',
                        }}>
                        {item.time} {item.classname}
                      </Text>
                      <View
                        style={{
                          flexDirection: 'row',
                          justifyContent: 'center',
                          alignItems: 'center',
                          marginVertical: 5,
                          marginBottom: 10,
                        }}>
                        <Text
                          style={{
                            color: 'orange',
                            fontSize: 18,
                            textAlign: 'center',
                          }}>
                          {item.location}
                        </Text>
                        <Text
                          style={{
                            color: 'orange',
                            fontSize: 13,
                            textAlign: 'center',
                          }}>
                          {' '}
                          {'(' + ' ' + item.instructor_name + ' ' + ')'}
                        </Text>
                      </View>
                    </View>
                  </TouchableOpacity>
                );
              }}
              keyExtractor={(item, index) => index.toString()}
            />
          </View>
        </ScrollView>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  topview: {
    height: 60,
    width: '100%',
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  maintext: {
    color: '#f5c849',
    fontSize: 16,
    fontWeight: 'bold',
    textTransform: 'uppercase',
  },
  dropdown: {
    height: 43,
    borderRadius: 8,
    shadowColor: '#3d3e40',
    shadowOffset: {width: 8, height: 8},
    shadowOpacity: 0.5,
    shadowRadius: 8,
    elevation: 8,
    width: '50%',
    padding: 15,
    borderWidth: 1,
    borderColor: 'white',
    backgroundColor: '#3d3e40',
  },
  placeholderStyle: {
    fontSize: 14,
    color: 'white',
  },
  selectedTextStyle: {
    fontSize: 14,
    padding: 5,
    color: 'white',
  },
  show: {
    textAlign: 'center',
    color: 'white',
  },
});
