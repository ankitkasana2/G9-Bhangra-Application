import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  Image,
  Modal,
  Platform,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import moment from 'moment-timezone';

const AdminNotifications = ({ navigation, route }) => {
  const [adminid, setAdminid] = useState('');
  const [notifications, setNotifications] = useState([]);
  const [backgroundStates, setBackgroundStates] = useState({});
  const [msgid, setMsgid] = useState('');
  const [data, setData] = useState([]);
  const [refreshing, setRefreshing] = useState(false);
  const [refreshed, setRefreshed] = useState(false);
  const [loader, setLoader] = useState(true);


  useEffect(() => {
    const id = route.params.id;
    setAdminid(id);
    getnotifications();
  }, [notifications]);
  // console.log(adminid);

  useEffect(() => {
    // Refresh the screen when the refreshed state changes
    const unsubscribe = navigation.addListener('focus', () => {
      if (refreshed) {
        getnotifications();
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

  const getnotifications = async () => {
    try {
      await fetch(
        `https://www.sales.g9media.ca/mobile_api/admin_get_notification`,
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
          setLoader(false);
          console.log(JSON.stringify(json));
          setNotifications(json);
        })
        .catch(error => console.log('error', error));
    } catch (error) {
      console.log('error', error);
    }
  };

  const notificationread = async messageId => {
    try {
      await fetch(`https://www.sales.g9media.ca/mobile_api/message_read`, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          message_id: messageId,
          id: adminid,
        }),
      })
        .then(response => response.json())
        .then(result => {
          setMsgid(messageId);
          setBackgroundStates(preState => ({
            ...preState,
            [messageId]: true,
          }));
        });

      navigation.navigate('AdminMessageRead', {
        msg: notifications.find(item => item.message_id === messageId).message,
      });
    } catch (error) {
      console.log('eror', error);
    }
  };



  const onRefresh = () => {
    setRefreshing(true);
    getnotifications();

    setTimeout(() => {
      // After the task is done, set refreshing to false to stop the loader
      setRefreshing(false);
    }, 2000); // Simulating a delay of 2 seconds
  };

  const formatDate = dateString => {
    return moment(dateString).format('ddd DD MMM YYYY');
  };

  const formatTime = dateString => {
    return moment(dateString).format('hh:mm A');
  };

  return (
    <View
      style={{
        flex: 1,
        backgroundColor: Platform.OS == 'ios' ? '#bfbdbd' : 'black',
      }}>
      <View style={styles.headerContainer}>
        <TouchableOpacity onPress={() => navigation.goBack()}>
          <Image
            style={{
              width: 25,
              height: 25,
              tintColor: 'orange',
            }}
            source={require('../../../Assets/Image/back1.png')}
          />
        </TouchableOpacity>
        <View
          style={{
            width: '80%',
            justifyContent: 'center',
            alignItems: 'center',
            alignSelf: 'center',
          }}>
          <Text style={styles.headertext}>Notifications</Text>
        </View>
      </View>
      <ScrollView
        style={{ flex: 1, backgroundColor:'black' }}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={onRefresh}
            colors={['#9Bd35A', 'red', 'blue']}
            tintColor={"orange"}
          />
        }>
        <View
          style={{
            flex: Platform.OS == 'ios' ? 1 : 1,
            backgroundColor: Platform.OS == 'ios' ? 'black' : '',
          }}>
          {
            notifications.length > 0 ?
             ( <FlatList
                data={notifications}
                renderItem={({ item }) => (
                  <View>
                    <TouchableOpacity
                      onPress={() => notificationread(item.message_id)}
                      style={[
                        styles.msg,
                        { backgroundColor: item.read === 0 ? '#3B3B3B' : '#1d2f40' },
                      ]}>
                      {item.type === 'recived' ? (
                        <View style={{ flexDirection: 'row' }}>
                          <Image
                            source={require('../../../Assets/Image/receive2.png')}
                            style={{ width: 30, height: 30, borderRadius: 50 }}
                          />
                          <View style={{ flexDirection: 'column' }}>
                            <Text
                              style={[
                                styles.text2,
                                { marginLeft: 8, marginBottom: 5 },
                              ]}>
                              <Text style={{ color: '#cfc5bc', fontWeight: 'bold' }}>
                                {item.sender_name}{' '}
                              </Text>
                              <Text style={{ color: '#ebb215', marginTop: 50 }}>
                                {' '}
                                .
                              </Text>
                              <Text style={{ color: '#cfc5bc', fontWeight: 'bold' }}>
                                {' '}
                                {formatDate(item.date)}, {formatTime(item.date)}
                              </Text>
                            </Text>

                            <Text
                              style={[styles.text, { marginLeft: 8, marginTop: 10 }]}>
                             {item.time} {item.classname} ({item.location})
                            </Text>

                            <Text style={[styles.text2, { marginLeft: 8 }]}>
                              {item.message.split(' ').slice(0, 12).join(' ')}
                              {item.message.split(' ').length > 12 ? '...' : ''}
                            </Text>
                          </View>
                        </View>
                      ) : item.type === 'send' ? (
                        <View style={{ flexDirection: 'row' }}>
                          <Image
                            source={require('../../../Assets/Image/send.png')}
                            style={{ width: 30, height: 30, borderRadius: 50 }}
                          />
                          <View style={{ flexDirection: 'column' }}>
                            <Text
                              style={[
                                styles.text2,
                                { marginLeft: 8, marginBottom: 5 },
                              ]}>
                              <Text style={{ color: '#cfc5bc', fontWeight: 'bold' }}>
                                {item.sender_name}{' '}
                              </Text>
                              <Text style={{ color: '#ebb215', marginTop: 50 }}>
                                {' '}
                                .
                              </Text>
                              <Text style={{ color: '#cfc5bc', fontWeight: 'bold' }}>
                                {' '}
                                {formatDate(item.date)}, {formatTime(item.date)}
                              </Text>
                            </Text>

                            <Text
                              style={[styles.text, { marginLeft: 8, marginTop: 10 }]}>
                              {item.time} {item.classname} ({item.location})
                            </Text>

                            <Text style={[styles.text2, { marginLeft: 8 }]}>
                              {item.message.split(' ').slice(0, 12).join(' ')}
                              {item.message.split(' ').length > 12 ? '...' : ''}
                            </Text>
                          </View>
                        </View>
                      ) : null}
                    </TouchableOpacity>
                  </View>
                )}
              />)

              :
             ( <View style={{ justifyContent: "center", alignItems: 'center', width: '95%', margin: 10, padding: 10, backgroundColor: '#1d2f40' }}>
                <Text style={{ color: 'white', fontSize: 15, fontWeight: 'bold', textAlign: 'center' }}>Notifications not found !!</Text>
              </View>)
          }

        </View>
      </ScrollView>
      <Modal
          transparent={true}
          visible={loader}
          animationType="fade"
          onRequestClose={() => setLoader(false)}>
          <View
            style={{
              flex: 1,
              justifyContent: 'center',
              alignItems: 'center',
              backgroundColor: 'rgba(76, 76, 77,0.5)',
            }}>
            <ActivityIndicator size={'large'} color={'orange'} />
          </View>
        </Modal>
    </View>
  );
};

const styles = StyleSheet.create({
  headerContainer: {
    height: 55,
    width: '100%',
    backgroundColor: '#3d3e40',
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 10,
    marginTop: Platform.OS === 'ios' ? 57 : 0,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.3,
    shadowRadius: 2,
    elevation: 4,
  },
  headertext: {
    color: '#f5c849',
    fontSize: 18,
    fontWeight: 'bold',
  },
  msg: {
    margin: 2,
    padding: 10,
    width: '95%',
    justifyContent: 'center',
    alignSelf: 'center',
    marginVertical: 5,
    borderRadius: 12,
    marginTop: 12,
    padding: 16,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.3,
    shadowRadius: 2,
    elevation: 4,
  },
  text: {
    // color: '#ccc6c2',
    color: 'orange',
    fontSize: 14,
    fontWeight: '600',
  },
  text2: {
    marginTop: 8,
    color: '#cfc5bc',
    fontSize: 12,
    fontWeight: 'bold',
  },
});

export default AdminNotifications;
