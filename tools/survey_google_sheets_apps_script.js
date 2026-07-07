/**
 * Google Apps Script Web App for Customer Survey Google Sheet sync.
 *
 * Setup:
 * 1. Create a Google Sheet with a tab named "Survey Responses".
 * 2. Open Extensions > Apps Script.
 * 3. Paste this file.
 * 4. Set SHEET_ID and SECRET_TOKEN.
 * 5. Deploy > New deployment > Web app:
 *    - Execute as: Me
 *    - Who has access: Anyone
 * 6. Copy the Web App URL to Admin > Settings > Notifications > Google Sheet Sync for Survey.
 */

const SHEET_ID = 'PASTE_YOUR_GOOGLE_SHEET_ID_HERE';
const SHEET_NAME = 'Survey Responses';
const SECRET_TOKEN = 'CHANGE_THIS_TO_THE_SAME_SECRET_AS_ADMIN_SETTINGS';

function doPost(e) {
  try {
    const body = JSON.parse(e.postData.contents || '{}');
    if (body.secret !== SECRET_TOKEN) {
      return jsonResponse({ ok: false, error: 'unauthorized' });
    }

    const ss = SpreadsheetApp.openById(SHEET_ID);
    const sheet = ss.getSheetByName(SHEET_NAME) || ss.insertSheet(SHEET_NAME);
    ensureHeader(sheet);

    sheet.appendRow([
      new Date(),
      body.submitted_at || '',
      body.campaign || '',
      body.session_id || '',
      body.staff_code || '',
      body.reward_code || '',
      body.country || '',
      body.first_time || '',
      body.traveling_with || '',
      body.favorite_products || '',
      body.shopping_reasons || '',
      body.time_in_store || '',
      body.experience_ideas || '',
      body.memorable_ideas || '',
      body.impressed_store || '',
      body.impressed_reason || '',
      body.shipping_interest || '',
      body.delivery_services || '',
      body.hotel_delivery_interest || '',
      body.shopping_problems || '',
      body.shipping_support || '',
      body.live_watched || '',
      body.live_platform || '',
      body.live_interest || '',
      body.live_content || '',
      body.live_shipping_interest || '',
      body.social_trigger || '',
      body.social_platform || '',
      body.missing_in_thai_souvenir || '',
      body.dream_experience || '',
      body.member_interest || '',
      body.member_benefits || '',
      body.member_channels || '',
      body.after_return_online_interest || ''
    ]);

    return jsonResponse({ ok: true });
  } catch (err) {
    return jsonResponse({ ok: false, error: String(err) });
  }
}

function ensureHeader(sheet) {
  if (sheet.getLastRow() > 0) return;
  sheet.appendRow([
    'Synced At',
    'Submitted At',
    'Campaign',
    'Session ID',
    'Staff Code',
    'Reward Code',
    'Country',
    'First Time / Repeat',
    'Traveling With',
    'Favorite Products',
    'Shopping Reasons',
    'Time In Store',
    'Experience Ideas',
    'Memorable Ideas',
    'Impressed Store',
    'Impressed Reason',
    'Shipping Interest',
    'Delivery Services',
    'Hotel Delivery Interest',
    'Shopping Problems',
    'Shipping Support',
    'Live Watched',
    'Live Platform',
    'In-store Live Interest',
    'Live Content',
    'Live + International Shipping',
    'Social Trigger',
    'Social Platform',
    'Missing In Thai Souvenir Stores',
    'Dream Experience',
    'Member Interest',
    'Member Benefits',
    'Member Channels',
    'After Return Online / Live Interest'
  ]);
}

function jsonResponse(payload) {
  return ContentService
    .createTextOutput(JSON.stringify(payload))
    .setMimeType(ContentService.MimeType.JSON);
}
