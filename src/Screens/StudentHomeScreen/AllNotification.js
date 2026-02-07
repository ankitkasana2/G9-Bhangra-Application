import React, { useEffect, useState, useCallback } from 'react';
import {
  Text,
  View,
  StyleSheet,
  TouchableOpacity,
  Image,
  Alert,
  KeyboardAvoidingView,
  Modal,
  ActivityIndicator,
  FlatList,
  ScrollView,
  Platform,
  RefreshControl,
} from 'react-native';
import moment from 'moment-timezone';

const AllNotification = ({ navigation, route }) => {

  const [allnotification, setAllnotification] = useState([]);
  const [msgid, setMsgid] = useState('');
  const [data, setData] = useState('');
  const [backgroundStates, setBackgroundStates] = useState({});
  const [refreshing, setRefreshing] = useState(false);
  const [refreshed, setRefreshed] = useState(false);

  const [loader, setLoader] = useState(true);

  const { id } = route.params;

  useEffect(() => {

    fetchnotification();
  }, [allnotification]);

  useEffect(() => {
    const unsubscribe = navigation.addListener('focus', () => {
      if (refreshed) {
        // Alert.alert('Home Screen refreshed');
        fetchnotification();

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



  const fetchnotification = async () => {

 

    try {

      const response = await fetch(
        `https://www.sales.g9media.ca/mobile_api/get_notification?id=${id}&from_id=${id}`,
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
      setAllnotification(json);
    

    } catch (error) {
      console.log('error', error);
    } finally {
      setTimeout(() => {
        setLoader(false);
      }, 2000);
    }
  };



  const notificationread = async messageId => {
    const myHeaders = new Headers();
    myHeaders.append('Content-Type', 'application/json');

    const raw = JSON.stringify({
      message_id: messageId,
      id: id,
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
      .then(response => response.json())
      .then(result => {
        setMsgid(messageId);
        setBackgroundStates(preState => ({
          ...preState,
          [messageId]: true,
        }));

        navigation.navigate('MessageRead', {
          msg: allnotification.find(item => item.message_id === messageId)
            .message,
        });
      })
      .catch(error => console.error('this is error', error));
  };

  const handleNotificationPress = messageId => {
    setMsgid(messageId);
    setBackgroundStates(prevState => ({
      ...prevState,
      [messageId]: true,
    }));

    navigation.navigate('MessageRead', {
      msg: allnotification.find(item => item.message_id === messageId).message,
      //   userDetails: allnotification
    });
  };



  const onRefresh = () => {
    setRefreshing(true);
    fetchnotification();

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
    <View style={{ flex: 1, }}>
      <View style={styles.headerContainer}>
        <TouchableOpacity
          onPress={() => navigation.goBack()}
          style={styles.backButton}>
          <Image
            style={styles.backImage}
            source={require('../../../Assets/Image/back1.png')}
          />
        </TouchableOpacity>

        <View style={styles.titleContainer}>
          <Text style={styles.maintext}>Notifications </Text>
        </View>
      </View>

      <ScrollView
        showsVerticalScrollIndicator={false}
        style={{ flex: 1, backgroundColor: '#000' }}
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
            marginTop: 12,
          }}>
          {
            allnotification.length > 0 ?
              <FlatList
                data={allnotification}
                renderItem={({ item }) => (
                  <TouchableOpacity
                    onPress={() => {
                      notificationread(item.message_id);
                    }}
                    style={[
                      styles.msg,
                      { backgroundColor: item.read === 0 ? '#3B3B3B' : '#1d2f40' },
                    ]}>
                    {item.type === 'recived' ?
                      (
                        <View style={{ flexDirection: 'row' }}>
                          <Image
                            source={require('../../../Assets/Image/receive2.png')}
                            style={{ width: 30, height: 30, borderRadius: 50 }}
                          />
                          <View style={{ flexDirection: 'colum' }}>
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
                      ) :
                      item.type === 'send' ?
                        (
                          <View style={{ flexDirection: 'row' }}>
                            <Image
                              source={require('../../../Assets/Image/send.png')}
                              style={{ width: 30, height: 30, borderRadius: 50 }}
                            />
                            <View style={{ flexDirection: 'colum' }}>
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
                        ) :
                        null
                    }
                  </TouchableOpacity>
                )}
                keyExtractor={item => item.message_id.toString()}
                onLayout={() => {
                  setTimeout(() => {
                    setLoader(false);
                  }, 5000);
                }}
              />
              :
              <View style={{ width: '95%', margin: 10, padding: 10, backgroundColor: '#1d2f40' }}>
                <Text style={{ color: 'white', fontSize: 15, fontWeight: 'bold', textAlign: 'center' }}>Notifications not found !!</Text>
              </View>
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
          <ActivityIndicator size={'large'} color={'skyblue'} />
        </View>
      </Modal>
    </View>
  );
};

const styles = StyleSheet.create({
  headerContainer: {
    height: 70,
    width: '100%',
    backgroundColor: '#3d3e40',
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 10,
    marginTop: Platform.OS === 'ios' ? 57 : 0,
  },
  mainText: {
    color: 'orange',
    fontSize: 17,
    fontWeight: 'bold',
    marginRight: 16,
    textAlign: 'center',
  },
  subText: {
    color: 'orange',
    fontSize: 14,
    // fontWeight: 'bold',
    marginTop: 5,
    textAlign: 'center',
    marginRight: 16,
  },
  backImage: {
    width: 25,
    height: 25,
    tintColor: 'orange',
  },
  titleContainer: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    Width: '100%',
  },
  maintext: {
    color: '#f5c849',
    fontSize: 18,
    fontWeight: 'bold',
    alignSelf: 'center',
    marginRight: 15,
  },
  notification: {
    minHeight: 90,
    marginVertical: 5,
    padding: 10,
    width: '92%',
    justifyContent: 'center',
    borderRadius: 12,
    justifyContent: 'center',
    alignSelf: 'center',
    elevation: 8,
  },
  msg: {
  
    width: '95%',
    justifyContent: 'center',
    alignSelf: 'center',
    marginVertical: 5,
    borderRadius: 12,
    marginTop: 12,
    padding: 15,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.3,
    shadowRadius: 2,
    elevation: 4,
  },
  text: {
    // color: '#ccc6c2',
    color: 'orange',
    fontSize: 13,
    fontWeight: '600',
  },
  text2: {
    marginTop: 8,
    color: '#cfc5bc',
    fontSize: 12,
    fontWeight: 'bold',
  },
});

export default AllNotification;
