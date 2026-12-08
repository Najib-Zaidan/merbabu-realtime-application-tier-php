# merbabu-realtime-application-tier-php

Studi kasus pengembangan aplikasi perangkat lunak desktop cross-platform dengan pendekatan *3-Tier Architecture Pattern* (client-tier, application-tier, data-tier) dan *Layered Architecture Pattern* (presentation layer, business logic layer, data access layer, data source layer), dilengkapi *Realtime Server* berbasis WebSocket. Tema: Sistem Informasi Penyewaan Alat Camping (Merbabu Base Camp).

## 3-Tier Architecture Pattern

1. *Client-Tier (Java Swing)* https://github.com/Najib-Zaidan/merbabu-realtime-client-tier-swing
    - *Presentation Layer* (MVC Pattern)
        - model
        - view
        - controller
        - worker (background thread)
        - api
2. *Application-Tier (PHP Native)* https://github.com/Najib-Zaidan/merbabu-realtime-application-tier-php
    - *Business Logic Layer* (Service Layer Pattern)
        - services
        - core/App
        - core/Controller
        - controllers
    - *Data Access Layer* (DAO Pattern)
        - core/Model
        - models
        - config
3. *Data-Tier (DBMS MySQL)* https://github.com/mahesadzia/merbabu-data-tier
    - *Data Source Layer*
        - Database Engine

## Realtime Server

- *Realtime Server (Node.js + ws)* https://github.com/maulanaBakar/merbabu-web-socket-realtime-server
    - WebSocket server yang menyiarkan perubahan data ke semua client-tier secara realtime.
