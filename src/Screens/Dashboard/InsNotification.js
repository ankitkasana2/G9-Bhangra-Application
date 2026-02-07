import React, {useEffect, useState, useCallback} from 'react';
import {
  FlatList,
  Image,
  Platform,
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
  Modal,
  ActivityIndicator,
  Alert,
  RefreshControl,
} from 'react-native';
import Toast from 'react-native-toast-message';
import moment from 'moment-timezone';
import {isCryptoKey} from 'util/types';

const InsNotification = ({navigation, route}) => {
  const {id, instructorName} = route.params;

  const [insid, setInsid] = useState('');
  const [notifications, setNotifications] = useState([]);
  const [backgroundStates, setBackgroundStates] = useState({});
  const [msgid, setMsgid] = useState('');
  const [data, setData] = useState([]);
  const [loader, setLoader] = useState(true);
  const [refreshed, setRefreshed] = useState(false);
  const [refreshing, setRefreshing] = useState(false);

  // console.warn(msgid)
  useEffect(() => {
    getnotifications();
  }, []);
  console.log('instructo id ', id);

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
    setTimeout(() => {
      setLoader(false);
    }, 3000);

    try {
      await fetch(
        `https://www.sales.g9media.ca/mobile_api/get_notification?id=${instructorName}&from_id=${id}`,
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
          console.log('console.log' + JSON.stringify(json));
          setNotifications(json);
        })
        .catch(error => console.log('error', error));
    } catch (error) {
      console.log('error', error);
    }
  };

  const notificationread = async messageId => {
    const myHeaders = new Headers();
    myHeaders.append('Content-Type', 'application/json');

    const raw = JSON.stringify({
      message_id: messageId,
      id: instructorName,
    });

    const requestOptions = {
      method: 'POST',
      headers: myHeaders,
      body: raw,
      redirect: 'follow',
    };

    fetch(
      'https://www.sales.g9media.ca/mobile_api/message_read',
      requestOptions,
    )
      .then(response => response.text())
      .then(result => {
        setMsgid(messageId);
        setBackgroundStates(preState => ({
          ...preState,
          [messageId]: true,
        }));

        navigation.navigate('InsMessage', {
          msg: notifications.find(item => item.message_id === messageId)
            .message,
          date: notifications.date,
          classname: notifications.classname,
          location: notifications.location,
          time: notifications.time,
          sender_name: notifications.sender_name,
        });

        // navigation.navigate('InsMessage', {
        //   msg: notifications.find(item => item.message_id === messageId)
        //     .message,
        // });

        // console.log("HelloAnkit",result)
      })
      .catch(error => console.error(error));
  };

  const formatDate = dateString => {
    return moment(dateString).format('ddd DD MMM YYYY');
  };

  const formatTime = dateString => {
    return moment(dateString).format('hh:mm A');
  };
  const onRefresh = () => {
    setRefreshing(true);
    getnotifications();

    setTimeout(() => {
      // After the task is done, set refreshing to false to stop the loader
      setRefreshing(false);
    }, 2000); // Simulating a delay of 2 seconds
  };

  return (
    <View
      style={{
        flex: 1,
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
        style={{flex: 1, width: '100%', backgroundColor: 'black'}}
        showsVerticalScrollIndicator={false}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={onRefresh}
            colors={['#fff', 'red', 'blue']}
            tintColor={'orange'}
          />
        }>
        {notifications.length > 0 ? (
          <FlatList
            style={{width: '100%', borderRadius: 8}}
            data={notifications}
            renderItem={({item}) => {
              // console.log('flat list data ', item);
              return (
                <View>
                  <TouchableOpacity
                    onPress={() => {
                      notificationread(item.message_id);
                    }}
                    style={[
                      styles.msg,
                      {
                        backgroundColor:
                          item.read === 0 ? '#3B3B3B' : '#1d2f40',
                      },
                    ]}>
                    {item.type === 'recived' ? (
                      <View style={{flexDirection: 'row'}}>
                        <Image
                          source={require('../../../Assets/Image/receive2.png')}
                          style={{width: 30, height: 30, borderRadius: 50}}
                        />
                        <View style={{flexDirection: 'column'}}>
                          <Text
                            style={[
                              styles.text2,
                              {marginLeft: 8, marginBottom: 5},
                            ]}>
                            <Text
                              style={{color: '#cfc5bc', fontWeight: 'bold'}}>
                              {item.sender_name}{' '}
                            </Text>
                            <Text style={{color: '#ebb215', marginTop: 50}}>
                              {' '}
                              .
                            </Text>
                            <Text
                              style={{color: '#cfc5bc', fontWeight: 'bold'}}>
                              {' '}
                              {formatDate(item.date)}, {formatTime(item.date)}
                            </Text>
                          </Text>

                          <Text
                            style={[
                              styles.text,
                              {marginLeft: 8, marginTop: 10},
                            ]}>
                            {item.time} {item.classname} ({item.location})
                          </Text>

                          <Text style={[styles.text2, {marginLeft: 8}]}>
                            {item.message.split(' ').slice(0, 12).join(' ')}
                            {item.message.split(' ').length > 12 ? '...' : ''}
                          </Text>
                        </View>
                      </View>
                    ) : item.type === 'send' ? (
                      <View style={{flexDirection: 'row'}}>
                        <Image
                          source={require('../../../Assets/Image/send.png')}
                          style={{width: 30, height: 30, borderRadius: 50}}
                        />
                        <View style={{flexDirection: 'column'}}>
                          <Text
                            style={[
                              styles.text2,
                              {marginLeft: 8, marginBottom: 5},
                            ]}>
                            <Text
                              style={{color: '#cfc5bc', fontWeight: 'bold'}}>
                              {item.sender_name}{' '}
                            </Text>
                            <Text style={{color: '#ebb215', marginTop: 50}}>
                              {' '}
                              .
                            </Text>
                            <Text
                              style={{color: '#cfc5bc', fontWeight: 'bold'}}>
                              {' '}
                              {formatDate(item.date)}, {formatTime(item.date)}
                            </Text>
                          </Text>

                          <Text
                            style={[
                              styles.text,
                              {marginLeft: 8, marginTop: 10},
                            ]}>
                            {item.time} {item.classname} ({item.location})
                          </Text>

                          <Text style={[styles.text2, {marginLeft: 8}]}>
                            {item.message.split(' ').slice(0, 12).join(' ')}
                            {item.message.split(' ').length > 12 ? '...' : ''}
                          </Text>
                        </View>
                      </View>
                    ) : null}
                  </TouchableOpacity>
                </View>
              );
            }}
          />
        ) : (
          <View
            style={{
              width: '95%',
              margin: 10,
              padding: 10,
              backgroundColor: '#1d2f40',
            }}>
            <Text
              style={{
                color: 'white',
                fontSize: 15,
                fontWeight: 'bold',
                textAlign: 'center',
              }}>
              Notifications not found !!
            </Text>
          </View>
        )}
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
    shadowOffset: {width: 0, height: 2},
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
    padding: 15,
    width: '95%',
    justifyContent: 'center',
    alignSelf: 'center',
    marginVertical: 5,
    borderRadius: 12,
    marginTop: 12,
    shadowColor: '#000',
    shadowOffset: {width: 0, height: 2},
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

export default InsNotification;
