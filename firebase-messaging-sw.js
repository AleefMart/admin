importScripts('https://www.gstatic.com/firebasejs/8.3.2/firebase-app.js');
importScripts('https://www.gstatic.com/firebasejs/8.3.2/firebase-messaging.js');

firebase.initializeApp({
    apiKey: "AIzaSyAlaPfPXLueBheEPgVpw_JnOJKzDj2x9cA",
    authDomain: "aleef-mart-afb30.firebaseapp.com",
    projectId: "aleef-mart-afb30",
    storageBucket: "aleef-mart-afb30.firebasestorage.app",
    messagingSenderId: "347826549972",
    appId: "1:347826549972:web:e8eb9fb4aaeb9f0ea47741",
    measurementId: "G-WN777B80WS"
});

const messaging = firebase.messaging();
messaging.setBackgroundMessageHandler(function (payload) {
    return self.registration.showNotification(payload.data.title, {
        body: payload.data.body ? payload.data.body : '',
        icon: payload.data.icon ? payload.data.icon : ''
    });
});