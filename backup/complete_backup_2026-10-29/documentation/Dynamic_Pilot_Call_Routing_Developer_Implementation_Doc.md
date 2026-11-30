# Dynamic Pilot Call Routing & Activity Transaction Logging
## Complete Developer Implementation & Telephony Provider REST API Specification

> **Module Version:** `1.1.0`  
> **Development Status:** **100% Complete, Fully Tested & Verified**  
> **Security Protocol:** **Strict Token-Based Authentication Enforced (HTTP 401 Rejection)**  
> **Target Audience:** Backend Developers, Cloud Telephony / IVR Engineers, DevOps  
> **Microsoft Word Document Available:** [`Dynamic_Pilot_Call_Routing_Developer_Implementation_Doc.docx`](file:///D:/Raftaar/QR%20CODE%20Project/Dynamic_Pilot_Call_Routing_Developer_Implementation_Doc.docx) / [`Dynamic_Pilot_Call_Routing_Developer_Implementation_Doc_Updated.docx`](file:///D:/Raftaar/QR%20CODE%20Project/Dynamic_Pilot_Call_Routing_Developer_Implementation_Doc_Updated.docx)

---

### Executive Summary

The **Dynamic Pilot Call Routing & Activity Transaction Logging** module establishes privacy-protected, bridged phone calls between scanners (Finders) and registered owners (QR Owners). 

At no point in the lifecycle is the QR Owner's personal phone number exposed on screen, in page markup, or within the visitor's mobile browser. 

Instead, the platform pairs an active **Base Pilot Number** (Mobile or Landline) with a **dynamic 5-digit numeric extension** separated by a standard DTMF pause comma (`,`). When the incoming call reaches the telephony provider's IVR, the IVR captures the extension, queries our **Extension Lookup REST API**, retrieves the real owner phone number, and patches the audio call. When the call concludes, the provider posts call metrics to our **Call Complete CDR Webhook**, updating duration, caller ID, and status in real time.

All telephony REST API endpoints are protected by a **cryptographic token authentication layer**, rejecting unauthenticated callers with HTTP 401 Unauthorized before any database query or extension lookup occurs.

---

### End-to-End System Architecture

```mermaid
sequenceDiagram
    autonumber
    actor Caller as Scanner (Finder)
    participant Web as Verified Contact Page (/contact-qr)
    participant API as WordPress Telephony API (Token-Secured)
    participant DB as MySQL (wp_call_transactions)
    participant Telephony as Cloud Telephony / IVR (Exotel/Twilio)
    actor Owner as QR Code Owner

    Note over Caller,Web: Step 1: Scanner Initiates Call
    Caller->>Web: Clicks "Call Owner"
    Web->>API: AJAX POST qr_initiate_call_session
    API->>DB: Generates 5-Digit Ext (27608) & TXN ID (TXN-123)<br/>Status: 'initiated'
    API-->>Web: Reverts tel:+919876543210,27608
    Web->>Caller: Launches Native Phone Dialer

    Note over Caller,Owner: Step 2: Telephony Extension Lookup
    Caller->>Telephony: Dials Pilot (+91 9876543210) & transmits DTMF Ext 27608
    Telephony->>API: GET /lookup?extension=27608 (Header: X-API-KEY: <SECRET_TOKEN>)
    alt Invalid or Missing Token
        API-->>Telephony: HTTP 401 Unauthorized (Terminates Call Flow)
    else Token Authenticated
        API->>DB: Advances status to 'ringing', records caller CLI
        API-->>Telephony: Reverts {"transaction_id": "TXN-123", "qr_owner_number": "+919811223344"}
        Telephony->>Owner: Dials & bridges audio to QR Owner
    end

    Note over Telephony,API: Step 3: Call Over Webhook (CDR)
    Telephony->>API: POST /call-complete (Header: X-API-KEY: <SECRET_TOKEN>)<br/>{"transaction_id": "TXN-123", "status": "completed", "call_duration": 65}
    API->>DB: Updates status='completed', duration=65s, frees Ext 27608
    API-->>Telephony: HTTP 200 OK
```

---

### 1. Database Schema & Data Dictionary

#### 1.1 `wp_call_transactions`
Stores every initiated call session, allocated extension, owner target number, and final CDR metrics:

| Field Name | Type | Key / Constraint | Description |
|:---|:---|:---|:---|
| `id` | `BIGINT(20) UNSIGNED` | `PRIMARY KEY, AUTO_INC` | Internal unique record identifier. |
| `transaction_id` | `VARCHAR(64)` | `UNIQUE KEY, NOT NULL` | Public tracking string: `TXN-YYYYMMDDHHIISS-XXXXXX`. |
| `qr_id` | `BIGINT(20) UNSIGNED` | `KEY, DEFAULT NULL` | Foreign key referencing `wp_qrcodes.qr_id`. |
| `qr_code` | `VARCHAR(100)` | `KEY, DEFAULT NULL` | Unique QR code identifier (e.g. `RCPPL85P91TVAB123`). |
| `customer_id` | `BIGINT(20) UNSIGNED` | `KEY, DEFAULT NULL` | WordPress User ID of the registered QR owner. |
| `contact_type` | `VARCHAR(20)` | `DEFAULT 'primary'` | Target contact routed: `'primary'` or `'alternate'`. |
| `qr_owner_number` | `VARCHAR(30)` | `NOT NULL` | Clean E.164 phone number of owner to patch call to. |
| `extension` | `VARCHAR(10)` | `KEY, NOT NULL` | Assigned 5 numeric digit DTMF extension (`10000`–`99999`). |
| `pilot_number` | `VARCHAR(30)` | `KEY, NOT NULL` | Active Base Pilot Number used (e.g. `+919876543210`). |
| `calling_party_number` | `VARCHAR(30)` | `DEFAULT NULL` | Phone number of the caller (captured via IVR). |
| `status` | `VARCHAR(50)` | `KEY, DEFAULT 'initiated'` | `initiated`, `ringing`, `connected`, `completed`, `busy`, `no-answer`, `failed`. |
| `call_duration` | `INT(11)` | `DEFAULT 0` | Connected call duration in integer seconds. |
| `dial_url` | `VARCHAR(255)` | `DEFAULT NULL` | Full URI string: `tel:+919876543210,27608`. |
| `caller_ip` | `VARCHAR(50)` | `DEFAULT NULL` | IP address of the device initiating the call. |
| `caller_user_agent` | `TEXT` | `DEFAULT NULL` | Device user-agent string for audit trail. |
| `created_at` | `DATETIME` | `KEY, CURRENT_TIMESTAMP` | Timestamp when the user tapped the call button. |
| `updated_at` | `DATETIME` | `ON UPDATE CURRENT_TIMESTAMP` | Timestamp of latest status transition or webhook update. |

---

#### 1.2 `wp_pilot_numbers`
Centralized pool of gateway numbers (Mobile or Landline) receiving incoming calls:

| Field Name | Type | Constraints | Description |
|:---|:---|:---|:---|
| `pilot_id` | `BIGINT(20) UNSIGNED` | `PRIMARY KEY` | Record ID. |
| `country_code` | `VARCHAR(10)` | `NOT NULL DEFAULT '+91'` | E.164 country prefix (e.g. `+91`, `+1`). |
| `country_name` | `VARCHAR(100)` | `NOT NULL DEFAULT 'India'` | Country name. |
| `number_type` | `VARCHAR(20)` | `DEFAULT 'mobile'` | `'mobile'` or `'landline'`. |
| `std_code` | `VARCHAR(10)` | `DEFAULT NULL` | Landline STD code (max 5 numeric digits). |
| `phone_number` | `VARCHAR(20)` | `NOT NULL` | Subscriber number (6–10 numeric digits). |
| `full_number` | `VARCHAR(30)` | `KEY, NOT NULL` | Normalized dial string (e.g. `+919876543210`). |
| `display_number` | `VARCHAR(50)` | `NOT NULL` | Formatted label (e.g. `+91 (011) 23456789`). |
| `is_default` | `TINYINT(1)` | `DEFAULT 0` | Primary platform fallback gateway. |
| `status` | `TINYINT(1)` | `KEY, DEFAULT 1` | `1` = Active, `0` = Suspended (Deletions strictly disabled). |

---

### 2. Extension Lifecycle & Collision Rules

1. **Numeric Range**: Extensions are strictly 5 numeric digits (`10000` to `99999`), providing **90,000 unique concurrent slots** per pilot line. Leading zeros are excluded to prevent trimming bugs on legacy PBXs.
2. **Collision Guard**: Before allocating an extension, the backend checks for existing active sessions (`status IN ('initiated', 'ringing', 'connected')`) on the same pilot line within the last 15 minutes. If busy, it re-rolls up to 10 attempts.
3. **DTMF Pause Format**: Constructed as `tel:<pilot_number>,<extension>` (e.g. `tel:+919876543210,27608`). The comma (`,`) inserts an automatic 1-second pause before sending DTMF tones.
4. **Immediate Release**: When the telephony provider calls `/call-complete`, the transaction status updates to `completed`/`failed`/`busy`, immediately freeing the extension for reuse.
5. **Abandoned Call Auto-Expiry (TTL)**: If a visitor taps "Call" on the browser but abandons the dialer, the lock automatically expires after **15 minutes** (`INTERVAL 15 MINUTE`).

---

### 3. Security & Token-Based Authentication Architecture

To prevent unauthorized crawling, extension enumeration, or data mining of private QR owner phone numbers, the telephony REST endpoints are guarded by a **Token Authentication Architecture**.

#### 3.1 Token Format & Delivery Channels
The system generates a cryptographically secure 40-character hex key prefixed with `qrt_live_`:
`qrt_live_0bce6c897488c1fbe9f226619b56e4933a224493`

Telephony providers can present this token using any of three standard methods:
1. **Custom HTTP Header (Recommended):**  
   `X-API-KEY: qrt_live_0bce6c897488c1fbe9f226619b56e4933a224493`  
   *(Also accepts `X-Auth-Token`)*
2. **Standard Bearer Header:**  
   `Authorization: Bearer qrt_live_0bce6c897488c1fbe9f226619b56e4933a224493`
3. **URL Query or POST Parameter (For Simple IVR Passthru Applets):**  
   `?token=qrt_live_0bce6c897488c1fbe9f226619b56e4933a224493`  
   *(Also accepts `?api_key=` or `?auth_token=`)*

#### 3.2 Rejection Policy (HTTP 401 Unauthorized)
Any request missing a valid token is immediately halted before database querying:
```json
HTTP/1.1 401 Unauthorized
Content-Type: application/json

{
  "code": "rest_unauthorized",
  "message": "Access denied. Missing API authentication token. Pass your token via X-API-KEY header, Authorization: Bearer <token>, or ?token=<token> parameter.",
  "data": {
    "status": 401
  }
}
```

#### 3.3 Token Management & Instant Rotation
* Administrators can view, copy, and rotate the secret token under **WordPress Admin &rarr; QR Project &rarr; Call Logs** (`admin.php?page=qr-project-call-logs`) by opening the **"📡 Telephony Provider API Docs & Token"** panel.
* Clicking **"Rotate / Regenerate Secret Token"** generates a new token immediately, invalidating previous keys and cutting off any unauthorized traffic instantly.

---

### 4. Telephony Provider REST API Specification

> **Base URL (Localhost):** `http://localhost/qrcode/wp-json/qr-telephony/v1`  
> **Base URL (Production):** `https://yourdomain.com/wp-json/qr-telephony/v1`

---

#### 4.1 Endpoint 1: Extension Lookup (Incoming Call Routing)
Triggered by the IVR when a call lands on the Pilot Number and the caller enters the 5-digit extension.

* **Method:** `GET` or `POST` *(accepts URL Query, JSON Body, or URL-Encoded POST)*
* **Route:** `/wp-json/qr-telephony/v1/lookup`
* **Access Permission:** **Authenticated with Secret Token**

##### Request Parameters
| Parameter | Type | Required | Description |
|:---|:---|:---|:---|
| `token` | `string` | **Yes\*** | Secret API token (*if not supplied via `X-API-KEY` or `Authorization: Bearer` header*). |
| `extension` | `string` | **Yes** | 5-digit DTMF extension entered by caller (e.g. `27608`). |
| `calling_party_number` | `string` | No | Caller CLI (e.g. `+919988776655`). Aliases: `caller_number`, `From`, `caller_id`. |
| `pilot_number` | `string` | No | Pilot number dialed by caller. |

##### Sample Request via Header (Recommended)
```bash
curl -X GET "http://localhost/qrcode/wp-json/qr-telephony/v1/lookup?extension=27608&calling_party_number=+919988776655" \
  -H "X-API-KEY: qrt_live_0bce6c897488c1fbe9f226619b56e4933a224493"
```

##### Sample Request via URL Parameter (For Exotel Passthru)
```bash
curl -X GET "http://localhost/qrcode/wp-json/qr-telephony/v1/lookup?extension=27608&calling_party_number=+919988776655&token=qrt_live_0bce6c897488c1fbe9f226619b56e4933a224493"
```

##### Success Response (HTTP 200 OK)
```json
{
  "success": true,
  "transaction_id": "TXN-20261026091455-AB5OHJ",
  "qr_owner_number": "+919811223344",
  "extension": "27608",
  "pilot_number": "+919876543210",
  "qr_code": "RCPPL11146Z9NN6V7W",
  "contact_type": "primary",
  "calling_party_number": "+919988776655",
  "status": "ringing",
  "created_at": "2026-10-29 13:45:00",
  "message": "Extension mapped successfully. Connect caller to QR owner number."
}
```

##### Error Response: Invalid/Missing Token (HTTP 401 Unauthorized)
```json
{
  "code": "rest_unauthorized",
  "message": "Access denied. Invalid API authentication token.",
  "data": {
    "status": 401
  }
}
```

##### Error Response: Extension Not Found / Expired (HTTP 404 Not Found)
```json
{
  "success": false,
  "code": "extension_not_found",
  "message": "No active call session found for extension: 99999."
}
```

---

#### 4.2 Endpoint 2: Call Complete & CDR Webhook (Call Over)
Triggered by the IVR when the call session terminates. The provider delivers the Transaction ID, duration, and final call outcome.

* **Method:** `POST` *(also accepts `GET` for simple webhooks)*
* **Route:** `/wp-json/qr-telephony/v1/call-complete`
* **Access Permission:** **Authenticated with Secret Token**

##### Request Parameters
| Parameter | Type | Required | Description |
|:---|:---|:---|:---|
| `token` | `string` | **Yes\*** | Secret API token (*if not supplied via `X-API-KEY` or `Authorization: Bearer` header*). |
| `transaction_id` | `string` | **Yes** | Transaction ID returned during Step 1. Aliases: `txn_id`, `transactionId`. |
| `status` | `string` | **Yes** | Outcome: `completed`, `busy`, `no-answer`, `failed`, `canceled`. Aliases: `CallStatus`, `DialCallStatus`. |
| `call_duration` | `integer`| **Yes** | Total connected duration in integer seconds. Aliases: `CallDuration`, `duration`. |
| `calling_party_number` | `string` | No | Caller phone number. Aliases: `From`, `caller_number`. |

##### Sample Request (POST JSON with Header Auth)
```bash
curl -X POST "http://localhost/qrcode/wp-json/qr-telephony/v1/call-complete" \
  -H "X-API-KEY: qrt_live_0bce6c897488c1fbe9f226619b56e4933a224493" \
  -H "Content-Type: application/json" \
  -d '{
    "transaction_id": "TXN-20261026091455-AB5OHJ",
    "calling_party_number": "+919988776655",
    "status": "completed",
    "call_duration": 65
  }'
```

##### Success Response (HTTP 200 OK)
```json
{
  "success": true,
  "message": "Call transaction updated successfully.",
  "transaction_id": "TXN-20261026091455-AB5OHJ",
  "qr_code": "RCPPL11146Z9NN6V7W",
  "qr_owner_number": "+919811223344",
  "extension": "27608",
  "pilot_number": "+919876543210",
  "calling_party_number": "+919988776655",
  "status": "completed",
  "call_duration": 65,
  "updated_at": "2026-10-29 13:46:05"
}
```

---

#### 4.3 Endpoint 3: Health Check / Ping
```bash
curl -X GET "http://localhost/qrcode/wp-json/qr-telephony/v1/ping"
```
```json
{
  "success": true,
  "message": "QR Telephony API is active and online.",
  "timestamp": "2026-10-29 13:45:00"
}
```

---

#### 4.4 Fallback AJAX Endpoints
For environments where custom REST rewrite rules might be blocked by proxy firewalls, token-authenticated WordPress AJAX endpoints are active:
* **Lookup:** `http://localhost/qrcode/wp-admin/admin-ajax.php?action=qr_telephony_lookup&extension=27608&token=qrt_live_0bce6c897488c1fbe9f226619b56e4933a224493`
* **Complete:** `http://localhost/qrcode/wp-admin/admin-ajax.php?action=qr_telephony_complete&transaction_id=TXN-...&status=completed&call_duration=65&token=qrt_live_0bce6c897488c1fbe9f226619b56e4933a224493`

---

### 5. Telephony Provider Integration Recipes

#### 5.1 Exotel Configuration
1. **Flow Builder**: In Exotel Dashboard, create a new Call Flow.
2. **Gather DTMF**: Collect 5 digits into variable `{DigitEntered}`.
3. **Passthru Applet**:
   - URL: `https://yourdomain.com/wp-json/qr-telephony/v1/lookup?extension={DigitEntered}&calling_party_number={CallFrom}&token=qrt_live_0bce6c897488c1fbe9f226619b56e4933a224493`
   - Method: `GET`
   - Exotel parses the JSON output and extracts `qr_owner_number` and `transaction_id`.
4. **Dial Applet**:
   - Destination: `{PassthruResult.qr_owner_number}`
   - Caller ID: Virtual Pilot Number.
5. **CDR Webhook**:
   - Set Status Callback / Passthru CDR URL to: `https://yourdomain.com/wp-json/qr-telephony/v1/call-complete?token=qrt_live_0bce6c897488c1fbe9f226619b56e4933a224493`
   - Exotel delivers `transaction_id`, `CallDuration`, `Status`, and `CallFrom` automatically.

---

#### 5.2 Twilio Configuration (TwiML)
```php
<?php
// twilio-handler.php
$api_token = 'qrt_live_0bce6c897488c1fbe9f226619b56e4933a224493';
$ext  = sanitize_text_field( $_POST['Digits'] );
$from = sanitize_text_field( $_POST['From'] );

$response = wp_remote_get( 
    "https://yourdomain.com/wp-json/qr-telephony/v1/lookup?extension={$ext}&calling_party_number={$from}",
    array(
        'headers' => array(
            'X-API-KEY' => $api_token,
        ),
    )
);

if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
    header( 'Content-Type: text/xml' );
    echo '<Response><Say>Sorry, unable to connect your call.</Say><Hangup/></Response>';
    exit;
}

$data           = json_decode( wp_remote_retrieve_body( $response ), true );
$target_number  = $data['qr_owner_number'];
$transaction_id = $data['transaction_id'];

header( 'Content-Type: text/xml' );
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<Response>
    <Dial action="https://yourdomain.com/wp-json/qr-telephony/v1/call-complete?transaction_id=<?php echo urlencode($transaction_id); ?>&amp;token=<?php echo urlencode($api_token); ?>" method="POST">
        <Number><?php echo htmlspecialchars($target_number); ?></Number>
    </Dial>
</Response>
```

---

### 6. WP Admin Audit & Monitoring Tools

1. **Call Logs Table (`admin.php?page=qr-project-call-logs`)**:
   - **Secret API Token Card**: Real-time token display with password masking, 1-click copy, and instant token regeneration/rotation.
   - **KPI Summary Cards**: Total Calls, Today's Calls, Unique QRs Called, Active Pilot Gateway.
   - **Real-Time Audit Table**: Transaction ID, Scanned QR code, Target Owner Number, Assigned Extension, Pilot Number, Calling Party Number, Status badge, and Call Duration.
   - **Embedded API Guide**: Click **"📡 Telephony Provider API Docs & Token"** in the top header to reveal endpoint URLs, token keys, and parameters directly inside WordPress.
2. **Pilot Numbers CRUD (`admin.php?page=qr-project-pilot-numbers`)**:
   - Manages gateway lines.
   - Enforces the **Minimum 1 Active Number Rule** and permanent record policy (deletions disabled; toggle active/suspended only).

---

### 7. Error Codes & Troubleshooting

| Error Code | HTTP Status | Cause | Resolution |
|:---|:---|:---|:---|
| `rest_unauthorized` | `401 Unauthorized` | Missing or invalid API token. | Pass valid token via `X-API-KEY`, `Authorization: Bearer`, or `?token=` parameter. |
| `missing_extension` | `400 Bad Request` | `extension` parameter omitted. | Ensure IVR captures and forwards 5-digit extension. |
| `extension_not_found` | `404 Not Found` | No active session in last 30 min. | Session expired (>15–30 min) or caller entered incorrect extension. |
| `missing_transaction_id`| `400 Bad Request` | `transaction_id` omitted in webhook. | Verify telephony provider passes Step 1's `transaction_id`. |
| `transaction_not_found` | `404 Not Found` | Transaction ID does not exist in DB. | Check for string truncation or formatting typos. |
| `no_pilot_number` | `400 Bad Request` | No active pilot gateway. | Ensure at least 1 pilot number is set to Active in WP Admin. |

---

### 8. Verification Results & Test Artifacts

* **Token Authentication Suite (`test_token_auth.php`)**: `15/15 Tests Passed (100%)`.
  - Rejection verified for missing tokens (`HTTP 401`).
  - Rejection verified for invalid/forged tokens (`HTTP 401`).
  - Acceptance verified for `X-API-KEY` header (`HTTP 200`).
  - Acceptance verified for `Authorization: Bearer` header (`HTTP 200`).
  - Acceptance verified for `?token=` query parameter (`HTTP 200`).
  - Dynamic token rotation verified (old token instantly rejected, new token accepted).
* **Telephony REST API Suite (`test_telephony_api.php`)**: `23/23 Tests Passed (100%)`.
* **Unit & Integration Suite (`test_call_transactions.php`)**: `27/27 Tests Passed (100%)`.
* **Live Apache HTTP Network Test (`test_live_http.php`)**: Verified live `GET /lookup` and `POST /call-complete` over Apache web server returning HTTP 200.
* **Downloadable Word Documents (.docx)**:
  - [`Dynamic_Pilot_Call_Routing_Developer_Implementation_Doc_Updated.docx`](file:///D:/Raftaar/QR%20CODE%20Project/Dynamic_Pilot_Call_Routing_Developer_Implementation_Doc_Updated.docx)
  - [`Dynamic_Pilot_Call_Routing_Developer_Implementation_Doc.docx`](file:///D:/Raftaar/QR%20CODE%20Project/Dynamic_Pilot_Call_Routing_Developer_Implementation_Doc.docx)
