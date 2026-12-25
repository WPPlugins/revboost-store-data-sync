/**
 * ============================================================================
 * RevBoost Store Data Sync for Google Sheets - Google Apps Script Integration Engine
 * ============================================================================
 * Author: RevBoostLab Suite
 * Description: Automated real-time data synchronization between
 *              Google Sheets and Site / WooCommerce.
 * Mode: {mode} (product | order | post | user)
 * ============================================================================
 */

// 1. CONFIGURATION PARAMETERS
const baseURL = "{site_url}";
const accessToken = "{token}";
const sheetTab = "{sheet_tab}";
const splitByCategory = false; // Set to true when Auto-Split Sheets by Category is enabled
const syncMode = "{mode}"; // Supported modes: 'product', 'order', 'post', 'user'

// Execution & Batch Limits
const MAX_BULK_DRAG_LIMIT = 7000; // 7,000 maximum allowed records in single drag-down/paste onEdit
const BATCH_SIZE = 100;  // Safe chunk size per HTTP request to Site

/**
 * Triggered automatically when the spreadsheet is opened.
 */
function onOpen() {
  revsheet_bootstrap();
}

/**
 * Bootstrap SheetSync menus.
 */
function revsheet_bootstrap() {
  if (!revsheet_is_active_sheet()) return;
  revsheet_build_custom_menu();
}

/**
 * Checks whether the currently active sheet is the configured sync tab.
 *
 * @return {boolean}
 */
/**
 * Determines whether a given sheet tab is eligible for sync.
 * When splitByCategory is true for products, any sheet with product columns is valid.
 *
 * @param {Sheet} sheet Target sheet tab.
 * @return {boolean}
 */
function revsheet_is_valid_sync_tab(sheet) {
  if (!sheet) return false;
  try {
    const name = sheet.getName();
    if (name === sheetTab) return true;
    if (typeof splitByCategory !== "undefined" && splitByCategory) {
      if (name.startsWith("_") || name.toLowerCase().indexOf("log") !== -1 || name.toLowerCase().indexOf("summary") !== -1) return false;
      const lastCol = sheet.getLastColumn();
      if (lastCol < 1) return false;
      const firstRow = sheet.getRange(1, 1, 1, lastCol).getValues()[0];
      return firstRow.some(function (col) {
        const c = String(col || "").trim().toLowerCase();
        return c === "id" || c === "product id" || c === "item id" || c === "sku" || c === "title" || c === "name" || c === "product name";
      });
    }
  } catch (err) { }
  return false;
}

/**
 * Checks whether the currently active sheet is the configured sync tab or a valid category tab.
 *
 * @return {boolean}
 */
function revsheet_is_active_sheet() {
  try {
    const activeSheet = SpreadsheetApp.getActiveSheet();
    if (!activeSheet) return false;
    if (activeSheet.getName() === sheetTab) return true;
    if (typeof splitByCategory !== "undefined" && splitByCategory) {
      return revsheet_is_valid_sync_tab(activeSheet);
    }
    return false;
  } catch (e) {
    return false;
  }
}

/**
 * Registers custom 'RevBoost Store Data Sync' menu in the Google Sheets toolbar.
 */
function revsheet_build_custom_menu() {
  try {
    const ui = SpreadsheetApp.getUi();
    let modeLabel = "Data";
    if (syncMode === "product") modeLabel = "Products";
    else if (syncMode === "order") modeLabel = "Orders";
    else if (syncMode === "post") modeLabel = "Posts";
    else if (syncMode === "user") modeLabel = "Users";

    const menu = ui.createMenu("RevBoost Store Data Sync")
      .addItem("⟱ Pull " + modeLabel + " from Site", "revsheet_pull_from_wordpress")
      .addSeparator();

    /* [REVSHEET_MENU_MODE_START] */
    const activeMode = (typeof syncMode === "string" ? syncMode : "product").toLowerCase().trim();

    if (activeMode === "product" || activeMode === "products") {
      menu.addItem("➕ Create Product (WooCommerce UX)", "revsheet_show_create_product_modal");
      menu.addSeparator();
    } else if (activeMode === "order" || activeMode === "orders") {
      menu.addItem("➕ Create Order (WooCommerce UX)", "revsheet_show_create_order_modal");
      menu.addSeparator();
    } else if (activeMode === "post" || activeMode === "posts") {
      menu.addItem("➕ Create Post (Site UX)", "revsheet_show_create_post_modal");
      menu.addSeparator();
    } else if (activeMode === "user" || activeMode === "users") {
      menu.addItem("➕ Create User (Site UX)", "revsheet_show_create_user_modal");
      menu.addSeparator();
    }

    /* [REVSHEET_MENU_MODE_END] */

    menu.addItem("ℹ️ About SheetSync", "revsheet_show_about_dialog")
      .addToUi();
  } catch (e) {
    Logger.log("Menu registration skipped: " + e.message);
  }
}

// ============================================================================
// 2. UTILITIES
// ============================================================================

/**
 * Extracts clean image URL from formula (e.g., =IMAGE("https://..."))
 *
 * @param {*} formulaOrVal
 * @return {string}
 */
function revsheet_extract_image_url(formulaOrVal) {
  if (typeof formulaOrVal === "string" && formulaOrVal.indexOf("=IMAGE(") !== -1) {
    const match = formulaOrVal.match(/=IMAGE\("([^"]+)"/i);
    if (match && match[1]) {
      return match[1];
    }
  }
  return formulaOrVal;
}

/**
 * Static column definitions mapping Sheet Headers to Database Keys (like ssgsw_columns).
 * Only headers with spaces or specific database mappings are converted.
 * Single headers without spaces (like ID, SKU) remain clean and unchanged.
 *
 * @param {string} [key] Optional header or field key to look up.
 * @param {boolean} [reversed] If true, look up Sheet Header by Database Field Key.
 * @param {string} [mode] Sync mode ('product', 'order', 'post', 'user').
 * @return {Object|string|null} Full mapping object or looked-up string key.
 */
function revsheet_columns(key, reversed, mode) {
  const currentMode = (mode || syncMode || "product").toLowerCase();
  let columns = {};

  if (currentMode === "product") {
    columns = {
      ID: "ID",
      "Product ID": "ID",
      "Parent ID": "parent_id",
      Type: "product_type",
      "Product Type": "product_type",
      SKU: "sku",
      sku: "sku",
      "Product Name": "name",
      "Product Title": "name",
      Name: "name",
      Title: "name",
      Price: "regular_price",
      "Regular Price": "regular_price",
      "Sale Price": "sale_price",
      Stock: "stock",
      "Stock Qty": "stock",
      "Stock Quantity": "stock",
      "Stock Status": "stock",
      Status: "post_status",
      "Product Status": "post_status",
      "Post Status": "post_status",
      post_status: "post_status",
      Description: "description",
      "Product Description": "description",
      "Post Content": "description",
      "Short Description": "short_description",
      "Product Short Description": "short_description",
      "Post Excerpt": "short_description",
      Category: "category",
      Categories: "category",
      Tags: "tags",
      Tag: "tags",
      Image: "image_url",
      "Image URL": "image_url",
      "Featured Image": "image_url",
      "Last Updated": "date_modified",
      Date: "date_created",
      "Date Created": "date_created",
      "Date Modified": "date_modified"
    };
  } else if (currentMode === "order") {
    columns = {
      "Order ID": "order_id",
      ID: "order_id",
      "Order Number": "order_id",
      Status: "status",
      "Order Status": "status",
      Date: "date_created",
      "Order Date": "date_created",
      "Date Created": "date_created",
      "Order Items": "order_items",
      Items: "order_items",
      "Customer Name": "customer_name",
      Customer: "customer_name",
      "Billing Email": "billing_email",
      Email: "billing_email",
      "Billing Phone": "billing_phone",
      Phone: "billing_phone",
      "Order Total": "order_total",
      Total: "order_total",
      "Order Total ($)": "order_total",
      Currency: "currency",
      "Payment Method": "payment_method",
      "Items Count": "items_count",
      "Item Count": "items_count",
      "Product Names": "item_names",
      "Item Names": "item_names",
      "Item SKUs": "item_skus",
      Quantities: "item_quantities",
      "Item Quantities": "item_quantities",
      "Shipping Method": "shipping_method",
      "Shipping Address": "shipping_address",
      "Customer Note": "customer_note"
    };
  } else if (currentMode === "post") {
    columns = {
      ID: "ID",
      "Post ID": "ID",
      Title: "post_title",
      "Post Title": "post_title",
      "Post Content": "post_content",
      Content: "post_content",
      Description: "post_content",
      "Post Excerpt": "post_excerpt",
      Excerpt: "post_excerpt",
      "Short Description": "post_excerpt",
      Status: "post_status",
      "Post Status": "post_status",
      Author: "post_author",
      "Post Author": "post_author",
      "Post Type": "post_type",
      Categories: "category",
      Category: "category",
      Tags: "tags",
      Tag: "tags",
      "Featured Image": "image_url",
      Image: "image_url",
      "Image URL": "image_url",
      "Date Published": "post_date",
      Date: "post_date",
      "Post Date": "post_date",
      "Live URL": "permalink",
      URL: "permalink",
      Permalink: "permalink",
      Slug: "post_name",
      "Post Name": "post_name"
    };
  } else if (currentMode === "user") {
    columns = {
      ID: "ID",
      "User ID": "ID",
      Username: "user_login",
      "User Login": "user_login",
      Email: "user_email",
      "User Email": "user_email",
      "Full Name": "display_name",
      "Display Name": "display_name",
      "First Name": "first_name",
      "Last Name": "last_name",
      Role: "role",
      "User Role": "role",
      "Registered Date": "user_registered",
      "Registration Date": "user_registered",
      "User Registered": "user_registered",
      Date: "user_registered",
      "Total Orders": "orders_count",
      "Orders Count": "orders_count",
      "Total Spent": "total_spent",
      "Total Spent ($)": "total_spent",
      Website: "user_url",
      "User URL": "user_url",
      Bio: "description",
      Description: "description",
      Phone: "billing_phone",
      "Billing Phone": "billing_phone"
    };
  } else if (currentMode === "stock_request") {
    columns = {
      "Log ID": "request_id",
      "Request ID": "request_id",
      ID: "request_id",
      "Product Name": "product_title",
      "Phone Number": "phone",
      "WhatsApp Notify": "whatsapp_link",
      "WhatsApp Notification Link": "whatsapp_link",
      "Product ID": "product_id",
      SKU: "product_sku",
      "Product Link": "product_url",
      "Product URL": "product_url",
      Status: "status",
      "Stock Status": "status",
      "Request Date": "created_at"
    };
  }

  if (key) {
    if (!reversed) {
      if (columns[key] !== undefined) return columns[key];
      if (typeof key === "string" && key.indexOf("($)") !== -1) {
        const clean = key.replace(/\s*\(\$\)/, "").trim();
        if (columns[clean] !== undefined) return columns[clean];
      }
      return null;
    } else {
      let reverse = {};
      for (let k in columns) {
        reverse[columns[k]] = k;
      }
      return reverse[key] || null;
    }
  }

  return columns;
}

/**
 * Converts a sheet column header to its database key:
 * 1. Headers matching defined columns (e.g. 'Regular Price' -> 'regular_price', 'Parent ID' -> 'parent_id').
 * 2. Any other header or custom field remains as-is without unwanted alteration.
 *
 * @param {string} header Raw header string from sheet row 1.
 * @param {string} [mode] Sync mode ('product', 'order', 'post', 'user').
 * @return {string} Data key.
 */
function revsheet_normalize_key(header, mode) {
  if (!header) return "";
  const trimmed = String(header).trim();
  const mapped = revsheet_columns(trimmed, false, mode);
  if (mapped) {
    return mapped;
  }
  return trimmed;
}

/**
 * Aligns raw data values to the sheet's actual row 1 column headers and appends the row.
 * Prevents mismatched or displaced columns when user has customized column order or layout.
 *
 * @param {Sheet} targetSheet The Google Sheet where row will be appended.
 * @param {Array} [rawRowData] Sequential array of values returned by Site.
 * @param {Object} [fieldMap] Key-value dictionary of all entity fields.
 * @param {string} [mode] Sync mode ('product', 'order', 'post', 'user').
 */
function revsheet_align_and_append_row(targetSheet, rawRowData, fieldMap, mode) {
  if (!targetSheet) return;

  const currentMode = (mode || syncMode || "product").toLowerCase();
  const lastCol = Math.max(1, targetSheet.getLastColumn());
  const headerValues = targetSheet.getRange(1, 1, 1, lastCol).getValues()[0];
  const headers = headerValues.map(function (h) { return String(h || "").trim(); });

  // If no fieldMap provided, fallback to rawRowData
  if (!fieldMap || typeof fieldMap !== "object") {
    if (Array.isArray(rawRowData) && rawRowData.length > 0) {
      targetSheet.appendRow(rawRowData);
    }
    return;
  }

  const alignedRow = [];
  for (let i = 0; i < headers.length; i++) {
    const rawHeader = headers[i];
    if (!rawHeader) {
      alignedRow.push("");
      continue;
    }

    const normKey = revsheet_normalize_key(rawHeader, currentMode);
    const cleanKey = rawHeader.toLowerCase().replace(/[\s\-\/\(\)\$]+/g, "_").replace(/^_+|_+$/g, "");
    let val = "";

    if (fieldMap[rawHeader] !== undefined) {
      val = fieldMap[rawHeader];
    } else if (normKey && fieldMap[normKey] !== undefined) {
      val = fieldMap[normKey];
    } else if (normKey && fieldMap[normKey.toLowerCase()] !== undefined) {
      val = fieldMap[normKey.toLowerCase()];
    } else if (cleanKey && fieldMap[cleanKey] !== undefined) {
      val = fieldMap[cleanKey];
    } else if (rawRowData && rawRowData[i] !== undefined) {
      val = rawRowData[i];
    }

    alignedRow.push(val !== null && val !== undefined ? String(val) : "");
  }

  targetSheet.appendRow(alignedRow);
}

// ============================================================================
// 3. ON-EDIT REALTIME TRIGGER (Only Edit & Webhook Logic)
// ============================================================================

/**
 * Triggered on cell edit.
 * In Google Apps Script, onEdit(e) automatically runs as a Simple Trigger,
 * but Simple Triggers have limited permissions (AuthMode.LIMITED) and cannot call UrlFetchApp.
 * We ignore execution if run without FULL authorization to prevent permission errors.
 *
 * @param {Object} e Google Sheets edit event object.
 */
function onEdit(e) {
  if (e && e.authMode && typeof ScriptApp !== "undefined" && ScriptApp.AuthMode) {
    if (e.authMode === ScriptApp.AuthMode.NONE || e.authMode === ScriptApp.AuthMode.LIMITED) {
      return;
    }
  }
  revsheet_handle_cell_edit(e);
}

/**
 * Dedicated installable trigger function.
 * You can select "onEditTrigger" when creating an installable trigger under Triggers > Add Trigger.
 *
 * @param {Object} e Google Sheets edit event object.
 */
function onEditTrigger(e) {
  revsheet_handle_cell_edit(e);
}

function revsheet_handle_cell_edit(e) {
  if (!e || !e.range) return;

  // Simple trigger execution guard: Simple triggers cannot execute UrlFetchApp.
  // The installable trigger (with AuthMode.FULL) handles the sync with full permissions.
  if (e.authMode && typeof ScriptApp !== "undefined" && ScriptApp.AuthMode) {
    if (e.authMode === ScriptApp.AuthMode.NONE || e.authMode === ScriptApp.AuthMode.LIMITED) {
      return;
    }
  }

  const sheet = e.range.getSheet();
  if (typeof splitByCategory !== "undefined" && splitByCategory) {
    if (!revsheet_is_valid_sync_tab(sheet)) return;
  } else {
    if (sheet.getName() !== sheetTab) return;
  }

  const startRow = e.range.getRow();
  const numRows = e.range.getNumRows();
  const startCol = e.range.getColumn();
  const numCols = e.range.getNumColumns();
  const lastCol = sheet.getLastColumn();

  // 1. Header row protection for single cell
  if (startRow <= 1 && numRows === 1) {
    if (e.oldValue !== undefined) {
      e.range.setValue(e.oldValue);
    }
    SpreadsheetApp.getActiveSpreadsheet().toast('Header row is protected and read-only.', 'Protected Header', 3);
    return;
  }

  // 2. Extract Headers
  const headers = sheet.getRange(1, 1, 1, lastCol).getValues()[0];

  // =========================================================================
  // MULTI-ROW / BULK DRAG-DOWN / RANGE PASTE HANDLING
  // =========================================================================
  if (numRows > 1 || numCols > 1) {
    const actualStartRow = Math.max(2, startRow);
    const actualNumRows = (startRow === 1) ? numRows - 1 : numRows;
    if (actualNumRows <= 0) return;

    // Safety guard against massive drag-downs that freeze Google Sheets
    if (actualNumRows > MAX_BULK_DRAG_LIMIT) {
      SpreadsheetApp.getActiveSpreadsheet().toast(
        "Bulk drag edit limit exceeded (" + actualNumRows.toLocaleString() + " rows). Maximum allowed in a single drag edit is " + MAX_BULK_DRAG_LIMIT.toLocaleString() + " rows to protect performance and prevent Google timeouts. Please edit up to " + MAX_BULK_DRAG_LIMIT.toLocaleString() + " rows at once.",
        "Bulk Edit Limit Exceeded",
        10
      );
      return;
    }

    const allRowValues = sheet.getRange(actualStartRow, 1, actualNumRows, lastCol).getValues();
    let bulkItems = [];

    for (let r = 0; r < actualNumRows; r++) {
      let currentRowNumber = actualStartRow + r;
      let rowVals = allRowValues[r];
      let rowObj = { _rowNumber: currentRowNumber };

      headers.forEach(function (h, idx) {
        if (!h) return;
        const cleanH = String(h).trim();
        const k = revsheet_normalize_key(cleanH, syncMode);
        if (k) {
          rowObj[k] = rowVals[idx];
        }
      });

      const hasId = rowObj.id || rowObj.ID || rowObj.product_id || rowObj.order_id || rowObj.post_id || rowObj.user_id;
      if (hasId) {
        bulkItems.push(rowObj);
      }
    }

    if (bulkItems.length > 0) {
      const totalBulk = bulkItems.length;

      if (totalBulk <= BATCH_SIZE) {
        revsheet_notify_sticky("Syncing " + totalBulk + " bulk updated rows to Site...", "Bulk SheetSync");
        const bulkPayload = {
          mode: syncMode,
          skip_writeback: true, // Super-fast: Skip redundant writeback for successfully updated rows
          rowData: bulkItems,
          items: bulkItems,
          firstIndex: actualStartRow,
          lastIndex: actualStartRow + actualNumRows - 1,
          timestamp: new Date().toISOString()
        };
        revsheet_send_webhook(bulkPayload, "Synced " + totalBulk + " rows successfully!", "/wp-json/revsheet/v1/update");
        if (typeof splitByCategory !== "undefined" && splitByCategory) {
          revsheet_propagate_bulk_cross_tab_edits(sheet, bulkItems, headers);
        }
      } else {
        // Chunk larger multi-row drag-downs into safe 100-item requests (with 5-minute safety threshold)
        const bulkStartTime = new Date().getTime();
        const maxBulkMs = 5 * 60 * 1000;

        for (let b = 0; b < totalBulk; b += BATCH_SIZE) {
          const elapsedMs = new Date().getTime() - bulkStartTime;
          if (elapsedMs > maxBulkMs) {
            SpreadsheetApp.getActiveSpreadsheet().toast(
              "Reached 5-minute execution limit. Synced " + b + " of " + totalBulk + " rows.",
              "Execution Limit Reached",
              10
            );
            break;
          }

          const chunk = bulkItems.slice(b, b + BATCH_SIZE);
          const currentEnd = Math.min(b + BATCH_SIZE, totalBulk);
          revsheet_notify_sticky("Syncing rows " + (b + 1) + " - " + currentEnd + " of " + totalBulk + "...", "Bulk SheetSync");
          const bulkPayload = {
            mode: syncMode,
            skip_writeback: true, // Super-fast: Skip redundant writeback for successfully updated rows
            rowData: chunk,
            items: chunk,
            firstIndex: chunk[0]._rowNumber,
            lastIndex: chunk[chunk.length - 1]._rowNumber,
            timestamp: new Date().toISOString()
          };
          const res = revsheet_send_webhook(bulkPayload, "Synced " + currentEnd + "/" + totalBulk + " rows!", "/wp-json/revsheet/v1/update");
          if (!res) break;
        }
        if (typeof splitByCategory !== "undefined" && splitByCategory) {
          revsheet_propagate_bulk_cross_tab_edits(sheet, bulkItems, headers);
        }
      }
    }
    return;
  }

  // =========================================================================
  // SINGLE CELL EDIT HANDLING
  // =========================================================================
  const row = startRow;
  const col = startCol;
  const headerName = String(headers[col - 1] || "").trim();
  if (!headerName) return;

  // Resolve database key using static mapping
  const fieldKey = revsheet_normalize_key(headerName, syncMode);

  const editedValue = e.range.getValue();
  const rowRange = sheet.getRange(row, 1, 1, lastCol);
  const rowValues = rowRange.getValues()[0];
  const rowFormulas = rowRange.getFormulas()[0];

  // Build clean rowData matching column schema
  let rowData = {};
  headers.forEach(function (h, idx) {
    if (!h) return;
    const cleanH = String(h).trim();
    let cellVal = rowValues[idx];
    if (rowFormulas[idx] && String(rowFormulas[idx]).indexOf("=IMAGE") !== -1) {
      cellVal = revsheet_extract_image_url(rowFormulas[idx]);
    }
    const k = revsheet_normalize_key(cleanH, syncMode);
    if (k) {
      rowData[k] = cellVal;
    }
  });

  // Guard: Block record creation on cell edit - a valid record ID is required
  const recordId = rowData["Log ID"] || rowData.log_id || rowData["Request ID"] || rowData.request_id || rowData.id || rowData.ID || rowData.product_id || rowData["Product ID"] || rowData.order_id || rowData["Order ID"] || rowData.post_id || rowData["Post ID"] || rowData.user_id || rowData["User ID"];
  if (!recordId || String(recordId).trim() === "") {
    let modeTitle = "records";
    let menuName = "RevBoost Store Data Sync menu";
    if (syncMode === "product") { modeTitle = "products"; menuName = "'Create Product (WooCommerce UX)'"; }
    else if (syncMode === "order") { modeTitle = "orders"; menuName = "'Create Order (WooCommerce UX)'"; }
    else if (syncMode === "post") { modeTitle = "posts"; menuName = "'Create Post (Site UX)'"; }
    else if (syncMode === "user") { modeTitle = "users"; menuName = "'Create User (Site UX)'"; }

    SpreadsheetApp.getActiveSpreadsheet().toast(
      "Creating new " + modeTitle + " directly from sheet cells is disabled. Please use " + menuName + " from the toolbar menu.",
      "Direct Creation Disabled",
      5
    );
    if (e.oldValue !== undefined) {
      e.range.setValue(e.oldValue);
    } else {
      e.range.clearContent();
    }
    return;
  }

  revsheet_notify_sticky("Syncing changes to Site...", "SheetSync");

  // 3. Dispatch Realtime Webhook Payload to Site
  const payload = {
    mode: syncMode,
    action: "cell_edit",
    row: row,
    column: col,
    header: headerName,
    field: fieldKey,
    targetField: fieldKey,
    newValue: editedValue,
    oldValue: e.oldValue,
    rowData: rowData,
    timestamp: new Date().toISOString()
  };

  const syncResult = revsheet_send_webhook(payload, (headerName || fieldKey) + " updated successfully!");

  // 4. Revert if Site determines field is non-editable or returns revert: true
  if (syncResult && syncResult.revert) {
    if (e.oldValue !== undefined) {
      e.range.setValue(e.oldValue);
    } else {
      e.range.clearContent();
    }
  } else {
    // 5. In-Sheet Cross-Tab Relational Linking:
    // If edit succeeded in Site, propagate the new value across all sibling tabs in this spreadsheet
    // containing the same Product ID (like an internal spreadsheet formula relation).
    if (typeof splitByCategory !== "undefined" && splitByCategory) {
      revsheet_propagate_cross_tab_edits(sheet, recordId, headerName, fieldKey, editedValue);
    }
  }
}

// ============================================================================
// 3.1. IN-SHEET CROSS-TAB RELATIONAL LINKING ENGINE
// ============================================================================

/**
 * Cross-Tab Relational Linking Engine:
 * When a cell is edited in any tab (e.g. category tab or master tab), this function finds all
 * other connected tabs in the spreadsheet that contain a row with the same Product ID and
 * synchronizes the edited column value across those tabs in real time.
 *
 * NOTE: Calling sheet.getRange().setValue() via Apps Script does NOT trigger Google Sheets onEdit(e),
 * so this propagation is 100% loop-safe and emits NO duplicate webhooks to Site!
 *
 * @param {Sheet}  sourceSheet Sheet where the original edit occurred.
 * @param {string} recordId    Product / entity ID.
 * @param {string} headerName  Column header title.
 * @param {string} fieldKey    Normalized field key.
 * @param {*}      newValue    New edited cell value.
 */
function revsheet_propagate_cross_tab_edits(sourceSheet, recordId, headerName, fieldKey, newValue) {
  if (!recordId) return;
  try {
    const ss = SpreadsheetApp.getActiveSpreadsheet();
    const allSheets = ss.getSheets();
    const sourceSheetName = sourceSheet.getName();

    allSheets.forEach(function (targetSheet) {
      // 1. Skip originating tab
      if (targetSheet.getName() === sourceSheetName) return;

      // 2. Only propagate to valid sync tabs (master tab or category tabs)
      if (!revsheet_is_valid_sync_tab(targetSheet)) return;

      const lastCol = targetSheet.getLastColumn();
      const lastRow = targetSheet.getLastRow();
      if (lastCol < 1 || lastRow < 2) return;

      // 3. Scan headers to locate ID column and matching Target column
      const targetHeaders = targetSheet.getRange(1, 1, 1, lastCol).getValues()[0];
      let idColIdx = -1;
      let targetColIdx = -1;

      for (let c = 0; c < targetHeaders.length; c++) {
        const hText = String(targetHeaders[c] || "").trim();
        const normKey = revsheet_normalize_key(hText, syncMode);

        if (idColIdx === -1) {
          if (normKey === 'id' || normKey === 'product_id' || normKey === 'order_id' || normKey === 'post_id' || normKey === 'user_id' || hText.toLowerCase() === 'id') {
            idColIdx = c + 1; // 1-based index
          }
        }

        if (targetColIdx === -1) {
          if (hText.toLowerCase() === headerName.toLowerCase() || (fieldKey && normKey === fieldKey)) {
            targetColIdx = c + 1; // 1-based index
          }
        }
      }

      if (idColIdx === -1 || targetColIdx === -1) return;

      // 4. Find all rows in targetSheet matching recordId and update target column
      const idValues = targetSheet.getRange(2, idColIdx, lastRow - 1, 1).getValues();
      for (let r = 0; r < idValues.length; r++) {
        const cellId = String(idValues[r][0] || "").trim();
        if (cellId === String(recordId).trim()) {
          targetSheet.getRange(r + 2, targetColIdx).setValue(newValue);
        }
      }
    });
    SpreadsheetApp.flush();
  } catch (err) {
    Logger.log("revsheet_propagate_cross_tab_edits error: " + err);
  }
}

/**
 * Bulk Cross-Tab Relational Linking Engine:
 * Synchronizes multi-row drag-downs or pastes across sibling tabs for matching Product IDs.
 *
 * @param {Sheet} sourceSheet Origination sheet.
 * @param {Array} bulkItems   List of row objects with IDs and edited keys.
 * @param {Array} headers     Header titles of source sheet.
 */
function revsheet_propagate_bulk_cross_tab_edits(sourceSheet, bulkItems, headers) {
  if (!bulkItems || bulkItems.length === 0) return;
  try {
    const ss = SpreadsheetApp.getActiveSpreadsheet();
    const allSheets = ss.getSheets();
    const sourceSheetName = sourceSheet.getName();

    allSheets.forEach(function (targetSheet) {
      if (targetSheet.getName() === sourceSheetName) return;
      if (!revsheet_is_valid_sync_tab(targetSheet)) return;

      const lastCol = targetSheet.getLastColumn();
      const lastRow = targetSheet.getLastRow();
      if (lastCol < 1 || lastRow < 2) return;

      const targetHeaders = targetSheet.getRange(1, 1, 1, lastCol).getValues()[0];
      let idColIdx = -1;
      const colMap = {};

      for (let c = 0; c < targetHeaders.length; c++) {
        const hText = String(targetHeaders[c] || "").trim();
        const normKey = revsheet_normalize_key(hText, syncMode);
        if (idColIdx === -1 && (normKey === 'id' || normKey === 'product_id' || normKey === 'order_id' || normKey === 'post_id' || normKey === 'user_id' || hText.toLowerCase() === 'id')) {
          idColIdx = c + 1;
        }
        if (normKey) {
          colMap[normKey] = c + 1;
        }
        colMap[hText.toLowerCase()] = c + 1;
      }

      if (idColIdx === -1) return;

      const idValues = targetSheet.getRange(2, idColIdx, lastRow - 1, 1).getValues();
      const rowIdMap = {};
      for (let r = 0; r < idValues.length; r++) {
        const cellId = String(idValues[r][0] || "").trim();
        if (cellId) {
          rowIdMap[cellId] = r + 2;
        }
      }

      bulkItems.forEach(function (item) {
        const recId = String(item.id || item.ID || item.product_id || item.order_id || item.post_id || item.user_id || "").trim();
        if (!recId || !rowIdMap[recId]) return;
        const targetRow = rowIdMap[recId];

        Object.keys(item).forEach(function (k) {
          if (k.startsWith('_') || k === 'id' || k === 'ID' || k === 'product_id' || k === 'order_id' || k === 'post_id' || k === 'user_id') return;
          const targetCol = colMap[k] || colMap[k.toLowerCase()];
          if (targetCol) {
            targetSheet.getRange(targetRow, targetCol).setValue(item[k]);
          }
        });
      });
    });
    SpreadsheetApp.flush();
  } catch (err) {
    Logger.log("revsheet_propagate_bulk_cross_tab_edits error: " + err);
  }
}

// ============================================================================
// 4. REST / WEBHOOK COMMUNICATION ENGINE
// ============================================================================

/**
 * Dispatches an HTTP POST request to the Site RevBoost Store Data Sync webhook endpoint.
 *
 * @param {Object} payload Data payload.
 * @param {string} successMessage Feedback message.
 * @return {Object|null}
 */
function revsheet_send_webhook(payload, successMessage, endpoint) {
  try {
    let spreadsheetId = "";
    try {
      spreadsheetId = SpreadsheetApp.getActiveSpreadsheet().getId();
    } catch (e) { }

    let currentTabName = sheetTab;
    try {
      const activeSheet = SpreadsheetApp.getActiveSheet();
      if (activeSheet && typeof activeSheet.getName === "function") {
        currentTabName = activeSheet.getName();
      }
    } catch (e) { }

    const targetEndpoint = endpoint || "/wp-json/revsheet/v1/action";
    const cleanBase = baseURL.replace(/\/+$/, "");
    const sep = targetEndpoint.indexOf("?") !== -1 ? "&" : "?";
    let url = cleanBase + targetEndpoint + sep + "token=" + encodeURIComponent(accessToken);
    if (spreadsheetId) {
      url += "&spreadsheet_id=" + encodeURIComponent(spreadsheetId) + "&sheet_tab=" + encodeURIComponent(currentTabName);
    }

    if (payload && typeof payload === "object") {
      payload.token = accessToken;
      payload.accessToken = accessToken;
      if (spreadsheetId) {
        payload.spreadsheet_id = spreadsheetId;
        payload.sheet_tab = currentTabName;
      }
    }

    const headers = {
      "X-RevSheet-Token": accessToken,
      "Authorization": "Bearer " + accessToken,
      "ngrok-skip-browser-warning": "1"
    };
    if (spreadsheetId) {
      headers["X-RevSheet-Spreadsheet-Id"] = spreadsheetId;
      headers["X-RevSheet-Sheet-Tab"] = currentTabName;
    }

    const options = {
      method: "POST",
      contentType: "application/json",
      payload: JSON.stringify(payload),
      muteHttpExceptions: true,
      headers: headers
    };

    const response = UrlFetchApp.fetch(url, options);
    const code = response.getResponseCode();
    const content = response.getContentText();

    if (code === 200) {
      try {
        const json = JSON.parse(content);
        if (json && json.revert) {
          revsheet_notify(json.message || "Field is read-only. Changes reverted.", "Edit Reverted");
          return json;
        }
        const msg = (json && json.message) ? json.message : (successMessage || "Synced successfully!");
        revsheet_notify(msg, "SheetSync Success");
        return json;
      } catch (e) {
        revsheet_notify(successMessage || "Synced successfully!", "SheetSync Success");
        return { success: true };
      }
    } else if (code === 401 || code === 403) {
      revsheet_notify_auth_error();
      return { success: false, auth_error: true };
    } else {
      revsheet_notify("Site returned error status " + code + ". Check site error logs.", "Sync Warning");
      return null;
    }
  } catch (err) {
    Logger.log("RevSheet webhook error: " + (err && err.message ? err.message : err));
    const errMsg = String(err && err.message ? err.message : err);
    if (
      errMsg.indexOf("permissions are not sufficient") !== -1 ||
      errMsg.indexOf("UrlFetchApp") !== -1 ||
      errMsg.indexOf("auth/script.external_request") !== -1
    ) {
      Logger.log("Permission warning suppressed (simple trigger concurrent execution): " + errMsg);
      return null;
    }
    revsheet_notify("Sync failed: " + errMsg, "Network Error");
    return null;
  }
}

// ============================================================================
// 5. PULL from Site
// ============================================================================

function revsheet_pull_from_wordpress() {
  let sheet = SpreadsheetApp.getActiveSpreadsheet().getSheetByName(sheetTab);
  if (typeof splitByCategory !== "undefined" && splitByCategory) {
    const active = SpreadsheetApp.getActiveSheet();
    if (active && revsheet_is_valid_sync_tab(active)) {
      sheet = active;
    }
  }
  if (!sheet) {
    revsheet_notify("Target sheet tab not found: " + sheetTab, "Error");
    return;
  }

  revsheet_notify_sticky("Contacting Site to fetch " + syncMode + " data...", "Connecting");

  try {
    let spreadsheetId = "";
    try {
      spreadsheetId = SpreadsheetApp.getActiveSpreadsheet().getId();
    } catch (e) { }

    const cleanBase = baseURL.replace(/\/+$/, "");
    const sheetParams = spreadsheetId ? ("&spreadsheet_id=" + encodeURIComponent(spreadsheetId) + "&sheet_tab=" + encodeURIComponent(sheetTab)) : "";
    const url = cleanBase + "/wp-json/revsheet/v1/action?mode=" + encodeURIComponent(syncMode) + "&action=count&token=" + encodeURIComponent(accessToken) + sheetParams;
    const headers = {
      "X-RevSheet-Token": accessToken,
      "Authorization": "Bearer " + accessToken,
      "ngrok-skip-browser-warning": "1"
    };
    if (spreadsheetId) {
      headers["X-RevSheet-Spreadsheet-Id"] = spreadsheetId;
      headers["X-RevSheet-Sheet-Tab"] = sheetTab;
    }
    const options = {
      method: "GET",
      muteHttpExceptions: true,
      headers: headers
    };

    const res = UrlFetchApp.fetch(url, options);
    if (res.getResponseCode() !== 200) {
      if (res.getResponseCode() === 401 || res.getResponseCode() === 403) {
        revsheet_notify_auth_error();
        return;
      }
      revsheet_notify("Failed to initiate fetch from Site.", "Error");
      return;
    }

    let info;
    try {
      info = JSON.parse(res.getContentText());
    } catch (parseErr) {
      const rawText = res.getContentText() || "";
      if (rawText.indexOf("ngrok") !== -1 || rawText.indexOf("You are about to visit") !== -1) {
        revsheet_notify("ngrok browser warning intercepted the request. Please ensure 'ngrok-skip-browser-warning' header is included in your Apps Script.", "ngrok Warning");
      } else {
        revsheet_notify("Site returned non-JSON data: " + rawText.substring(0, 80), "Parse Error");
      }
      return;
    }

    const totalItems = (info && info.total) ? info.total : ((info && info.data && info.data.total) ? info.data.total : 0);
    if (!totalItems) {
      revsheet_notify("No " + syncMode + " records found on Site.", "Empty Result");
      return;
    }

    const batchSize = 200;
    let offset = 0;
    let currentRow = 2;

    while (offset < totalItems) {
      revsheet_notify_sticky("Fetching items " + (offset + 1) + " - " + Math.min(offset + batchSize, totalItems) + " of " + totalItems + "...", "Downloading");
      const batchUrl = cleanBase + "/wp-json/revsheet/v1/action?mode=" + encodeURIComponent(syncMode) + "&action=fetch&offset=" + offset + "&limit=" + batchSize + "&token=" + encodeURIComponent(accessToken) + sheetParams;
      const batchRes = UrlFetchApp.fetch(batchUrl, options);
      if (batchRes.getResponseCode() !== 200) break;

      let batchData;
      try {
        batchData = JSON.parse(batchRes.getContentText());
      } catch (e) {
        break;
      }
      const rows = batchData.rows || (batchData.data && batchData.data.rows) || [];
      if (!rows.length) break;

      sheet.getRange(currentRow, 1, rows.length, rows[0].length).setValues(rows);
      currentRow += rows.length;
      offset += rows.length;
    }

    revsheet_notify("Successfully imported " + totalItems + " " + syncMode + " items!", "Fetch Complete");
  } catch (err) {
    revsheet_notify("Error pulling data from Site: " + err.message, "Fetch Error");
  }
}

// ============================================================================
// 7. UI HELPERS & NOTIFICATIONS
// ============================================================================

function revsheet_notify(msg, title) {
  try {
    SpreadsheetApp.getActiveSpreadsheet().toast(msg, title || "RevBoost Store Data Sync", 5);
  } catch (e) {
    Logger.log(title + ": " + msg);
  }
}

function revsheet_notify_sticky(msg, title) {
  try {
    SpreadsheetApp.getActiveSpreadsheet().toast(msg, title || "RevBoost Store Data Sync", -1);
  } catch (e) {
    Logger.log(title + ": " + msg);
  }
}

function revsheet_notify_auth_error() {
  try {
    const maskedToken = accessToken ? (accessToken.substring(0, 4) + '...' + accessToken.substring(Math.max(0, accessToken.length - 3))) : 'NOT SET';
    const html = HtmlService.createHtmlOutput(
      '<div style="font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif; padding: 15px;">' +
      '<h3 style="color: #dc2626; margin-top: 0;">Authentication Failed</h3>' +
      '<p style="font-size: 13px; line-height: 1.5;">Site rejected the SheetSync request. Please verify your Webhook Token and Site URL in Apps Script configurations.</p>' +
      '<div style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 10px 12px; border-radius: 6px; font-size: 12px; margin: 12px 0; line-height: 1.5;">' +
      '<strong>Configured Site URL:</strong> ' + baseURL + '<br>' +
      '<strong>Active Token:</strong> ' + maskedToken +
      '</div>' +
      '<p style="font-size: 12px; color: #64748b;">Navigate to Site Admin &gt; SheetSync &gt; Settings to verify or update your Webhook Token.</p>' +
      '</div>'
    ).setWidth(450).setHeight(210);
    SpreadsheetApp.getUi().showModalDialog(html, "RevBoost Store Data Sync");
  } catch (e) {
    revsheet_notify("Authentication failed with Site. Please check credentials.", "Auth Error");
  }
}

function revsheet_show_about_dialog() {
  try {
    const html = HtmlService.createHtmlOutput(
      '<div style="font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif; padding: 18px; color: #1e293b;">' +
      '<h3 style="margin-top: 0; color: #0066cc;">RevBoost Store Data Sync for Google Sheets</h3>' +
      '<p style="font-size: 13px; line-height: 1.5;">Real-time automated two-way synchronization engine between Google Sheets and WooCommerce / Site.</p>' +
      '<div style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 12px 14px; border-radius: 6px; font-size: 12.5px; margin: 14px 0; line-height: 1.6;">' +
      '<strong>Active Sync Mode:</strong> ' + syncMode + '<br>' +
      '<strong>Target Sheet Tab:</strong> ' + sheetTab + '<br>' +
      '<strong>Connected Site URL:</strong> ' + baseURL + '<br>' +
      '<strong>Max Drag-Down Limit:</strong> ' + MAX_BULK_DRAG_LIMIT.toLocaleString() + ' rows<br>' +
      '<strong>Batch Chunk Size:</strong> ' + BATCH_SIZE + ' items / request<br>' +
      '<div style="margin-top: 8px; font-size: 11.5px; color: #475569; border-top: 1px dashed #cbd5e1; padding-top: 6px;">💡 <em>Tip: Separate multiple Categories &amp; Tags with commas (e.g. Shoes, Running). Non-existent terms are created automatically.</em></div>' +
      '</div>' +
      '<p style="font-size: 12px; color: #64748b; margin-bottom: 0;">Powered by RevBoostLab Suite.</p>' +
      '</div>'
    ).setWidth(480).setHeight(310);
    SpreadsheetApp.getUi().showModalDialog(html, "About RevBoost Store Data Sync for Google Sheets");
  } catch (e) {
    revsheet_notify("RevBoost Store Data Sync for Google Sheets v1.0", "About");
  }
}

/* [REVSHEET_BASE_ENGINE_END] */

/* [REVSHEET_UX_START:product] */
// ============================================================================
// 6. WOOCOMMERCE PRODUCT CREATION UX MODAL ENGINE
// ============================================================================

/**
 * Opens the WooCommerce Product Creation Dialog inside Google Sheets.
 */
function revsheet_show_create_product_modal() {
  try {
    const html = HtmlService.createHtmlOutput(revsheet_get_create_product_html())
      .setWidth(960)
      .setHeight(700)
      .setTitle("➕ Create Product - WooCommerce Data Sync");
    SpreadsheetApp.getUi().showModalDialog(html, "Create WooCommerce Product");
  } catch (e) {
    revsheet_notify("Failed to open Create Product modal: " + e.message, "Error");
  }
}

/**
 * Server-side Apps Script handler: Posts product to Site and appends to Sheet.
 *
 * @param {Object} productData Product payload collected from modal dialog.
 * @return {Object} Result object.
 */
function revsheet_handle_create_product(productData) {
  try {
    if (!productData || !productData.title) {
      return { success: false, message: "Product title is required." };
    }

    const cleanBase = baseURL.replace(/\/+$/, "");
    const url = cleanBase + "/wp-json/revsheet/v1/action";

    // Read current sheet headers so server can also format row_data precisely
    let sheetHeaders = [];
    let sheet = null;
    let sheetId = "";
    let tabName = sheetTab;
    try {
      const ss = SpreadsheetApp.getActiveSpreadsheet();
      if (ss) { sheetId = ss.getId(); }
      sheet = SpreadsheetApp.getActiveSheet();
      if (sheet) { tabName = sheet.getName(); }
      const lastCol = Math.max(1, sheet.getLastColumn());
      const headerRow = sheet.getRange(1, 1, 1, lastCol).getValues()[0];
      sheetHeaders = headerRow.map(function (h) { return String(h || "").trim(); });
    } catch (e) { }

    const payload = {
      action: "create_product",
      mode: "product",
      token: accessToken,
      spreadsheet_id: sheetId,
      sheet_tab: tabName,
      headers: sheetHeaders,
      product: productData
    };

    const headers = {
      "Content-Type": "application/json",
      "X-RevSheet-Token": accessToken,
      "Authorization": "Bearer " + accessToken,
      "X-RevSheet-Spreadsheet-Id": sheetId,
      "X-RevSheet-Sheet-Tab": tabName
    };

    const options = {
      method: "POST",
      contentType: "application/json",
      payload: JSON.stringify(payload),
      muteHttpExceptions: true,
      headers: headers
    };

    const response = UrlFetchApp.fetch(url, options);
    const code = response.getResponseCode();
    const content = response.getContentText();

    let resData;
    try {
      resData = JSON.parse(content);
    } catch (parseErr) {
      return { success: false, message: "Invalid server response (HTTP " + code + "): " + content.substring(0, 100) };
    }

    if (code === 200 && resData && resData.success) {
      // Append newly created product row(s) to the active Google Sheet
      try {
        if (!sheet) sheet = SpreadsheetApp.getActiveSheet();
        if (sheet && resData.data) {
          revsheet_align_and_append_row(sheet, resData.data.row_data, resData.data.field_map, "product");

          if (resData.data.variation_rows && Array.isArray(resData.data.variation_rows)) {
            for (let v = 0; v < resData.data.variation_rows.length; v++) {
              const vMap = (resData.data.variation_field_maps && resData.data.variation_field_maps[v]) ? resData.data.variation_field_maps[v] : null;
              revsheet_align_and_append_row(sheet, resData.data.variation_rows[v], vMap, "product");
            }
          }
        }
      } catch (sheetErr) {
        Logger.log("Row append warning: " + sheetErr.message);
      }

      return {
        success: true,
        id: resData.data ? resData.data.product_id : 0,
        title: resData.data ? resData.data.product_title : productData.title,
        type: resData.data ? resData.data.product_type : productData.product_type,
        edit_url: resData.data ? resData.data.edit_url : "",
        permalink: resData.data ? resData.data.permalink : "",
        variation_count: resData.data ? resData.data.variation_count : 0,
        message: resData.message || "Product created successfully!"
      };
    } else {
      const errMsg = (resData && resData.message) ? resData.message : "Error creating product (HTTP " + code + ")";
      return { success: false, message: errMsg };
    }
  } catch (err) {
    return { success: false, message: "Connection error: " + err.message };
  }
}

/**
 * Returns the HTML/CSS/JS template for the WooCommerce Product Creation UX Modal.
 *
 * @return {string}
 */
function revsheet_get_create_product_html() {
  return '<!DOCTYPE html>' +
    '<html>' +
    '<head>' +
    '  <base target="_top">' +
    '  <style>' +
    '    * { box-sizing: border-box; margin: 0; padding: 0; }' +
    '    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; background: #f0f0f1; color: #2c3338; font-size: 13px; line-height: 1.4; padding: 0; }' +
    '    .wc-wrap { display: flex; flex-direction: column; height: 100vh; }' +
    '    .wc-header { background: #fff; border-bottom: 1px solid #dcdcde; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; }' +
    '    .wc-header h2 { font-size: 16px; font-weight: 700; color: #7f54b3; display: flex; align-items: center; gap: 8px; }' +
    '    .wc-badge { background: #7f54b3; color: #fff; font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 10px; text-transform: uppercase; }' +
    '    .wc-top-bar { background: #fff; border-bottom: 1px solid #c3c4c7; padding: 12px 20px; display: flex; gap: 15px; align-items: center; }' +
    '    .wc-title-box { flex: 1; }' +
    '    .wc-title-box input { width: 100%; font-size: 15px; font-weight: 600; padding: 8px 12px; border: 1px solid #8c8f94; border-radius: 4px; outline: none; }' +
    '    .wc-title-box input:focus { border-color: #7f54b3; box-shadow: 0 0 0 1px #7f54b3; }' +
    '    .wc-type-box, .wc-status-box { display: flex; flex-direction: column; gap: 3px; }' +
    '    .wc-type-box label, .wc-status-box label { font-size: 11px; font-weight: 600; color: #646970; text-transform: uppercase; }' +
    '    .wc-type-box select, .wc-status-box select { padding: 8px 10px; border: 1px solid #8c8f94; border-radius: 4px; font-size: 13px; background: #fff; font-weight: 500; cursor: pointer; }' +
    '    .wc-type-box select:focus, .wc-status-box select:focus { border-color: #7f54b3; }' +
    '    .wc-body { display: flex; flex: 1; overflow: hidden; background: #fff; }' +
    '    .wc-tabs-nav { width: 180px; background: #fafafa; border-right: 1px solid #dcdcde; display: flex; flex-direction: column; overflow-y: auto; }' +
    '    .wc-tab-btn { display: flex; align-items: center; gap: 8px; padding: 11px 14px; border: none; background: transparent; text-align: left; font-size: 12.5px; font-weight: 500; color: #50575e; cursor: pointer; border-bottom: 1px solid #f0f0f1; border-left: 3px solid transparent; transition: all 0.15s; }' +
    '    .wc-tab-btn:hover { background: #f6f7f7; color: #1d2327; }' +
    '    .wc-tab-btn.active { background: #fff; color: #7f54b3; font-weight: 700; border-left-color: #7f54b3; }' +
    '    .wc-tab-btn.tab-var { background: #fdf8ff; color: #7f54b3; }' +
    '    .wc-tab-btn.tab-var.active { background: #fff; }' +
    '    .wc-tab-content-area { flex: 1; padding: 18px 22px; overflow-y: auto; background: #fff; }' +
    '    .wc-tab-panel { display: none; }' +
    '    .wc-tab-panel.active { display: block; }' +
    '    .form-group { margin-bottom: 14px; }' +
    '    .form-row-2 { display: flex; gap: 14px; }' +
    '    .form-row-2 .form-group { flex: 1; }' +
    '    .form-row-3 { display: flex; gap: 12px; }' +
    '    .form-row-3 .form-group { flex: 1; }' +
    '    label { display: block; font-weight: 600; font-size: 12px; margin-bottom: 4px; color: #1d2327; }' +
    '    .form-desc { font-size: 11px; color: #646970; margin-top: 3px; }' +
    '    input[type="text"], input[type="number"], select, textarea { width: 100%; padding: 7px 10px; border: 1px solid #8c8f94; border-radius: 4px; font-size: 13px; outline: none; background: #fff; }' +
    '    input[type="text"]:focus, input[type="number"]:focus, select:focus, textarea:focus { border-color: #7f54b3; box-shadow: 0 0 0 1px #7f54b3; }' +
    '    textarea { resize: vertical; min-height: 70px; }' +
    '    .checkbox-label { display: flex; align-items: center; gap: 8px; cursor: pointer; font-weight: 500; font-size: 13px; }' +
    '    .checkbox-label input[type="checkbox"] { width: 16px; height: 16px; accent-color: #7f54b3; }' +
    '    .var-section { background: #fafafa; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 14px; margin-bottom: 14px; }' +
    '    .var-section-title { font-size: 12.5px; font-weight: 700; color: #1e293b; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center; }' +
    '    .attr-row { display: flex; gap: 8px; align-items: center; margin-bottom: 8px; background: #fff; padding: 6px 8px; border: 1px solid #cbd5e1; border-radius: 4px; }' +
    '    .attr-name-input { width: 130px !important; font-weight: 600; }' +
    '    .attr-val-input { flex: 1 !important; }' +
    '    .btn-remove-attr { background: #ef4444; color: #fff; border: none; border-radius: 4px; width: 26px; height: 26px; font-size: 14px; cursor: pointer; display: flex; align-items: center; justify-content: center; }' +
    '    .btn-secondary { background: #f0f0f1; border: 1px solid #8c8f94; color: #2c3338; padding: 5px 10px; border-radius: 4px; font-size: 11.5px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; }' +
    '    .btn-secondary:hover { background: #e0e0e0; }' +
    '    .btn-purple { background: #7f54b3; border: 1px solid #6c3fb5; color: #fff; padding: 6px 12px; border-radius: 4px; font-size: 12px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; }' +
    '    .btn-purple:hover { background: #6c3fb5; }' +
    '    .var-card { background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #7f54b3; border-radius: 4px; padding: 10px 12px; margin-bottom: 8px; }' +
    '    .var-card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; font-weight: 700; color: #7f54b3; font-size: 12px; }' +
    '    .var-grid { display: grid; grid-template-columns: 1.2fr 1fr 1fr 1fr 1fr; gap: 8px; }' +
    '    .wc-footer { background: #fff; border-top: 1px solid #dcdcde; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; }' +
    '    .wc-footer-msg { font-size: 12.5px; color: #64748b; font-weight: 500; display: flex; align-items: center; gap: 8px; }' +
    '    .wc-footer-actions { display: flex; gap: 10px; align-items: center; }' +
    '    .btn-cancel { background: transparent; border: 1px solid #c3c4c7; color: #50575e; padding: 8px 15px; border-radius: 4px; font-size: 12.5px; font-weight: 600; cursor: pointer; }' +
    '    .btn-cancel:hover { background: #f6f7f7; color: #1d2327; }' +
    '    .btn-create { background: #7f54b3; border: none; color: #fff; padding: 8px 18px; border-radius: 4px; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 1px 2px rgba(0,0,0,0.1); }' +
    '    .btn-create:hover { background: #6c3fb5; }' +
    '    .btn-create:disabled { background: #cbd5e1; cursor: not-allowed; }' +
    '    .spinner { display: inline-block; width: 14px; height: 14px; border: 2px solid rgba(255,255,255,0.3); border-radius: 50%; border-top-color: #fff; animation: spin 0.8s linear infinite; }' +
    '    @keyframes spin { to { transform: rotate(360deg); } }' +
    '    .img-preview { width: 70px; height: 70px; object-fit: cover; border-radius: 4px; border: 1px solid #cbd5e1; margin-top: 6px; display: none; }' +
    '    .notice-box { background: #f8fafc; border-left: 3px solid #7f54b3; padding: 8px 12px; border-radius: 3px; font-size: 12px; margin-bottom: 14px; color: #475569; }' +
    '    .success-view { display: none; text-align: center; padding: 40px 20px; }' +
    '    .success-icon { width: 52px; height: 52px; background: #22c55e; color: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 26px; margin: 0 auto 14px; }' +
    '    .success-title { font-size: 18px; font-weight: 700; color: #1e293b; margin-bottom: 6px; }' +
    '    .success-desc { font-size: 13px; color: #64748b; margin-bottom: 20px; line-height: 1.5; }' +
    '    .success-actions { display: flex; justify-content: center; gap: 10px; }' +
    '  </style>' +
    '</head>' +
    '<body>' +
    '  <div class="wc-wrap" id="wc-form-wrap">' +
    '    <div class="wc-header">' +
    '      <h2><span>📦</span> WooCommerce Product Creator <span class="wc-badge">Sheet Sync</span></h2>' +
    '      <span style="font-size: 11.5px; color: #64748b;">Creates in WooCommerce &amp; appends to Sheet</span>' +
    '    </div>' +
    '    <div class="wc-top-bar">' +
    '      <div class="wc-title-box">' +
    '        <label for="p-title">Product Name</label>' +
    '        <input type="text" id="p-title" placeholder="e.g. Premium Cotton T-Shirt" required autofocus>' +
    '      </div>' +
    '      <div class="wc-type-box">' +
    '        <label for="p-type">Product Data</label>' +
    '        <select id="p-type" onchange="revsheet_on_type_change()">' +
    '          <option value="simple">📦 Simple product</option>' +
    '          <option value="variable">🔀 Variable product</option>' +
    '          <option value="external">🔗 External/Affiliate product</option>' +
    '          <option value="grouped">👥 Grouped product</option>' +
    '        </select>' +
    '      </div>' +
    '      <div class="wc-status-box">' +
    '        <label for="p-status">Status</label>' +
    '        <select id="p-status">' +
    '          <option value="publish">Publish</option>' +
    '          <option value="draft">Draft</option>' +
    '          <option value="pending">Pending review</option>' +
    '        </select>' +
    '      </div>' +
    '    </div>' +
    '    <div class="wc-body">' +
    '      <div class="wc-tabs-nav">' +
    '        <button type="button" class="wc-tab-btn active" onclick="revsheet_open_tab(event, \'tab-general\')">' +
    '          <span class="tab-icon">⚙️</span> General' +
    '        </button>' +
    '        <button type="button" class="wc-tab-btn" onclick="revsheet_open_tab(event, \'tab-inventory\')">' +
    '          <span class="tab-icon">📦</span> Inventory' +
    '        </button>' +
    '        <button type="button" class="wc-tab-btn" onclick="revsheet_open_tab(event, \'tab-shipping\')">' +
    '          <span class="tab-icon">🚚</span> Shipping' +
    '        </button>' +
    '        <button type="button" class="wc-tab-btn tab-var" id="btn-tab-variations" onclick="revsheet_open_tab(event, \'tab-variations\')">' +
    '          <span class="tab-icon">🔀</span> Variations' +
    '        </button>' +
    '        <button type="button" class="wc-tab-btn" onclick="revsheet_open_tab(event, \'tab-categories\')">' +
    '          <span class="tab-icon">📁</span> Categories' +
    '        </button>' +
    '        <button type="button" class="wc-tab-btn" onclick="revsheet_open_tab(event, \'tab-images\')">' +
    '          <span class="tab-icon">🖼️</span> Images' +
    '        </button>' +
    '        <button type="button" class="wc-tab-btn" onclick="revsheet_open_tab(event, \'tab-description\')">' +
    '          <span class="tab-icon">📝</span> Description' +
    '        </button>' +
    '      </div>' +
    '      <div class="wc-tab-content-area">' +
    '        <!-- TAB: GENERAL -->' +
    '        <div class="wc-tab-panel active" id="tab-general">' +
    '          <div id="simple-prices-box">' +
    '            <div class="form-row-2">' +
    '              <div class="form-group">' +
    '                <label for="p-reg-price">Regular price ($)</label>' +
    '                <input type="number" step="0.01" min="0" id="p-reg-price" placeholder="e.g. 29.99">' +
    '              </div>' +
    '              <div class="form-group">' +
    '                <label for="p-sale-price">Sale price ($)</label>' +
    '                <input type="number" step="0.01" min="0" id="p-sale-price" placeholder="e.g. 19.99">' +
    '              </div>' +
    '            </div>' +
    '          </div>' +
    '          <div id="variable-price-notice" class="notice-box" style="display:none;">' +
    '            💡 <strong>Variable Product Active:</strong> Prices are configured individually for each variation under the <strong>Variations</strong> tab.' +
    '          </div>' +
    '          <div id="external-fields-box" style="display:none;">' +
    '            <div class="form-group">' +
    '              <label for="p-ext-url">Product URL</label>' +
    '              <input type="text" id="p-ext-url" placeholder="https://external-store.com/item">' +
    '              <div class="form-desc">Enter the external URL to the product.</div>' +
    '            </div>' +
    '            <div class="form-group">' +
    '              <label for="p-ext-btn">Button text</label>' +
    '              <input type="text" id="p-ext-btn" placeholder="Buy product">' +
    '            </div>' +
    '          </div>' +
    '        </div>' +
    '        <!-- TAB: INVENTORY -->' +
    '        <div class="wc-tab-panel" id="tab-inventory">' +
    '          <div class="form-group">' +
    '            <label for="p-sku">SKU</label>' +
    '            <input type="text" id="p-sku" placeholder="e.g. TSHIRT-COTTON-01">' +
    '            <div class="form-desc">Stock Keeping Unit (SKU) must be unique.</div>' +
    '          </div>' +
    '          <div class="form-group">' +
    '            <label class="checkbox-label">' +
    '              <input type="checkbox" id="p-manage-stock" onchange="revsheet_toggle_stock_fields()">' +
    '              Track stock quantity for this product' +
    '            </label>' +
    '          </div>' +
    '          <div id="stock-qty-box" style="display:none;">' +
    '            <div class="form-row-2">' +
    '              <div class="form-group">' +
    '                <label for="p-stock-qty">Quantity</label>' +
    '                <input type="number" id="p-stock-qty" min="0" placeholder="e.g. 50">' +
    '              </div>' +
    '              <div class="form-group">' +
    '                <label for="p-stock-status">Stock status</label>' +
    '                <select id="p-stock-status">' +
    '                  <option value="instock">In stock</option>' +
    '                  <option value="outofstock">Out of stock</option>' +
    '                  <option value="onbackorder">On backorder</option>' +
    '                </select>' +
    '              </div>' +
    '            </div>' +
    '          </div>' +
    '        </div>' +
    '        <!-- TAB: SHIPPING -->' +
    '        <div class="wc-tab-panel" id="tab-shipping">' +
    '          <div class="form-group">' +
    '            <label for="p-weight">Weight (kg)</label>' +
    '            <input type="number" step="0.01" min="0" id="p-weight" placeholder="e.g. 0.45">' +
    '          </div>' +
    '          <div class="form-row-3">' +
    '            <div class="form-group">' +
    '              <label for="p-length">Length (cm)</label>' +
    '              <input type="number" step="0.1" min="0" id="p-length" placeholder="0">' +
    '            </div>' +
    '            <div class="form-group">' +
    '              <label for="p-width">Width (cm)</label>' +
    '              <input type="number" step="0.1" min="0" id="p-width" placeholder="0">' +
    '            </div>' +
    '            <div class="form-group">' +
    '              <label for="p-height">Height (cm)</label>' +
    '              <input type="number" step="0.1" min="0" id="p-height" placeholder="0">' +
    '            </div>' +
    '          </div>' +
    '        </div>' +
    '        <!-- TAB: VARIATIONS -->' +
    '        <div class="wc-tab-panel" id="tab-variations">' +
    '          <div id="var-disabled-notice" class="notice-box">' +
    '            ⚠️ To create product variations, select <strong>Variable product</strong> from the "Product Data" dropdown at the top.' +
    '          </div>' +
    '          <div id="var-active-box" style="display:none;">' +
    '            <div class="var-section">' +
    '              <div class="var-section-title">' +
    '                <span>1. Define Product Attributes</span>' +
    '                <div style="display: flex; gap: 6px;">' +
    '                  <button type="button" class="btn-secondary" onclick="revsheet_add_attr(\'Color\', \'Red | Blue | Black\')">+ Add Color</button>' +
    '                  <button type="button" class="btn-secondary" onclick="revsheet_add_attr(\'Size\', \'S | M | L | XL\')">+ Add Size</button>' +
    '                  <button type="button" class="btn-secondary" onclick="revsheet_add_attr(\'\', \'\')">+ Custom</button>' +
    '                </div>' +
    '              </div>' +
    '              <div id="attr-list"></div>' +
    '              <button type="button" class="btn-purple" onclick="revsheet_generate_variations()">' +
    '                ⚡ Generate Variations from Attributes' +
    '              </button>' +
    '            </div>' +
    '            <div class="var-section">' +
    '              <div class="var-section-title">' +
    '                <span>2. Configured Variations (<span id="var-count">0</span>)</span>' +
    '                <div style="display: flex; gap: 6px; align-items: center;">' +
    '                  <input type="number" id="bulk-var-price" placeholder="Bulk Price $" style="width: 95px; padding: 4px 6px; font-size: 11.5px;">' +
    '                  <button type="button" class="btn-secondary" onclick="revsheet_apply_bulk_var_price()">Set All</button>' +
    '                </div>' +
    '              </div>' +
    '              <div id="var-list"></div>' +
    '            </div>' +
    '          </div>' +
    '        </div>' +
    '        <!-- TAB: CATEGORIES -->' +
    '        <div class="wc-tab-panel" id="tab-categories">' +
    '          <div class="form-group">' +
    '            <label for="p-cats">Categories</label>' +
    '            <input type="text" id="p-cats" placeholder="e.g. Clothing, T-Shirts, Summer">' +
    '            <div class="form-desc">Separate categories with commas. Any new category is created in WooCommerce automatically.</div>' +
    '          </div>' +
    '          <div class="form-group">' +
    '            <label for="p-tags">Product Tags</label>' +
    '            <input type="text" id="p-tags" placeholder="e.g. Cotton, Casual, Eco">' +
    '            <div class="form-desc">Separate tags with commas.</div>' +
    '          </div>' +
    '        </div>' +
    '        <!-- TAB: IMAGES -->' +
    '        <div class="wc-tab-panel" id="tab-images">' +
    '          <div class="form-group">' +
    '            <label for="p-img">Featured Image URL</label>' +
    '            <input type="text" id="p-img" placeholder="https://example.com/images/product.jpg" oninput="revsheet_preview_img(this.value, \'img-prev\')">' +
    '            <div class="form-desc">Direct public image link. Image will be attached to the WooCommerce product.</div>' +
    '            <img id="img-prev" class="img-preview" alt="Preview">' +
    '          </div>' +
    '          <div class="form-group">' +
    '            <label for="p-gallery">Gallery Image URLs</label>' +
    '            <input type="text" id="p-gallery" placeholder="https://...1.jpg, https://...2.jpg">' +
    '            <div class="form-desc">Comma-separated image URLs for product gallery.</div>' +
    '          </div>' +
    '        </div>' +
    '        <!-- TAB: DESCRIPTION -->' +
    '        <div class="wc-tab-panel" id="tab-description">' +
    '          <div class="form-group">' +
    '            <label for="p-short-desc">Short description (Excerpt)</label>' +
    '            <textarea id="p-short-desc" placeholder="Brief summary of the product displayed on shop pages..."></textarea>' +
    '          </div>' +
    '          <div class="form-group">' +
    '            <label for="p-full-desc">Full description</label>' +
    '            <textarea id="p-full-desc" style="min-height: 120px;" placeholder="Full rich description of the product..."></textarea>' +
    '          </div>' +
    '        </div>' +
    '      </div>' +
    '    </div>' +
    '    <div class="wc-footer">' +
    '      <div class="wc-footer-msg" id="wc-footer-msg"></div>' +
    '      <div class="wc-footer-actions">' +
    '        <button type="button" class="btn-cancel" onclick="google.script.host.close()">Cancel</button>' +
    '        <button type="button" class="btn-create" id="btn-submit" onclick="revsheet_submit_product()">' +
    '          <span>🚀</span> Create Product in WooCommerce' +
    '        </button>' +
    '      </div>' +
    '    </div>' +
    '  </div>' +
    '  <!-- SUCCESS VIEW -->' +
    '  <div class="success-view" id="wc-success-wrap">' +
    '    <div class="success-icon">✓</div>' +
    '    <h3 class="success-title">Product Created Successfully!</h3>' +
    '    <p class="success-desc" id="success-details"></p>' +
    '    <div class="success-actions">' +
    '      <a id="btn-view-wc" href="#" target="_blank" class="btn-purple" style="text-decoration: none; padding: 9px 18px;">✏️ View in WooCommerce</a>' +
    '      <button type="button" class="btn-secondary" onclick="revsheet_reset_form()" style="padding: 9px 16px;">➕ Create Another</button>' +
    '      <button type="button" class="btn-cancel" onclick="google.script.host.close()">Close</button>' +
    '    </div>' +
    '  </div>' +
    '  <script>' +
    '    let variationsData = [];' +
    '    function revsheet_open_tab(e, tabId) {' +
    '      document.querySelectorAll(".wc-tab-btn").forEach(b => b.classList.remove("active"));' +
    '      document.querySelectorAll(".wc-tab-panel").forEach(p => p.classList.remove("active"));' +
    '      e.currentTarget.classList.add("active");' +
    '      document.getElementById(tabId).classList.add("active");' +
    '    }' +
    '    function revsheet_on_type_change() {' +
    '      const type = document.getElementById("p-type").value;' +
    '      const isVar = (type === "variable");' +
    '      const isExt = (type === "external");' +
    '      document.getElementById("simple-prices-box").style.display = isVar ? "none" : "block";' +
    '      document.getElementById("variable-price-notice").style.display = isVar ? "block" : "none";' +
    '      document.getElementById("external-fields-box").style.display = isExt ? "block" : "none";' +
    '      document.getElementById("var-disabled-notice").style.display = isVar ? "none" : "block";' +
    '      document.getElementById("var-active-box").style.display = isVar ? "block" : "none";' +
    '      if (isVar) {' +
    '        const attrList = document.getElementById("attr-list");' +
    '        if (attrList.children.length === 0) {' +
    '          revsheet_add_attr("Color", "Red | Blue | Black");' +
    '          revsheet_add_attr("Size", "S | M | L | XL");' +
    '          revsheet_generate_variations();' +
    '        }' +
    '      }' +
    '    }' +
    '    function revsheet_toggle_stock_fields() {' +
    '      const checked = document.getElementById("p-manage-stock").checked;' +
    '      document.getElementById("stock-qty-box").style.display = checked ? "block" : "none";' +
    '    }' +
    '    function revsheet_preview_img(url, prevId) {' +
    '      const img = document.getElementById(prevId);' +
    '      if (url && (url.startsWith("http://") || url.startsWith("https://"))) {' +
    '        img.src = url;' +
    '        img.style.display = "block";' +
    '        img.onerror = function() { img.style.display = "none"; };' +
    '      } else { img.style.display = "none"; }' +
    '    }' +
    '    function revsheet_add_attr(name, vals) {' +
    '      const list = document.getElementById("attr-list");' +
    '      const row = document.createElement("div");' +
    '      row.className = "attr-row";' +
    '      row.innerHTML = `<input type="text" class="attr-name-input" placeholder="Name (e.g. Size)" value="${name}">` +' +
    '                      `<input type="text" class="attr-val-input" placeholder="Values separated by | (e.g. S | M | L)" value="${vals}">` +' +
    '                      `<button type="button" class="btn-remove-attr" onclick="this.parentElement.remove()">✕</button>`;' +
    '      list.appendChild(row);' +
    '    }' +
    '    function revsheet_generate_variations() {' +
    '      const attrRows = document.querySelectorAll("#attr-list .attr-row");' +
    '      const attrs = [];' +
    '      attrRows.forEach(r => {' +
    '        const name = r.querySelector(".attr-name-input").value.trim();' +
    '        const rawVals = r.querySelector(".attr-val-input").value.trim();' +
    '        if (name && rawVals) {' +
    '          const vals = rawVals.split("|").map(v => v.trim()).filter(v => v.length > 0);' +
    '          if (vals.length > 0) attrs.push({ name, vals });' +
    '        }' +
    '      });' +
    '      if (attrs.length === 0) {' +
    '        alert("Please add at least one attribute with values first.");' +
    '        return;' +
    '      }' +
    '      function cartesian(arr) {' +
    '        return arr.reduce((a, b) => a.flatMap(d => b.vals.map(e => ({ ...d, [b.name]: e }))), [{}]);' +
    '      }' +
    '      const combinations = cartesian(attrs);' +
    '      const parentSku = document.getElementById("p-sku").value.trim() || "VAR";' +
    '      variationsData = combinations.map((combo, idx) => {' +
    '        const comboTitle = Object.entries(combo).map(([k, v]) => `${k}: ${v}`).join(", ");' +
    '        const slugPart = Object.values(combo).join("-").toLowerCase().replace(/[^a-z0-9]+/g, "-");' +
    '        return {' +
    '          title: comboTitle,' +
    '          attributes: combo,' +
    '          sku: `${parentSku}-${slugPart}`,' +
    '          regular_price: "",' +
    '          sale_price: "",' +
    '          stock_quantity: 10,' +
    '          stock_status: "instock",' +
    '          manage_stock: true' +
    '        };' +
    '      });' +
    '      revsheet_render_variations();' +
    '    }' +
    '    function revsheet_render_variations() {' +
    '      const list = document.getElementById("var-list");' +
    '      list.innerHTML = "";' +
    '      document.getElementById("var-count").innerText = variationsData.length;' +
    '      variationsData.forEach((v, idx) => {' +
    '        const card = document.createElement("div");' +
    '        card.className = "var-card";' +
    '        card.innerHTML = `' +
    '          <div class="var-card-header">' +
    '            <span>#${idx + 1} - ${v.title}</span>' +
    '            <button type="button" class="btn-remove-attr" style="width:20px;height:20px;font-size:11px;" onclick="revsheet_remove_variation(${idx})">✕</button>' +
    '          </div>' +
    '          <div class="var-grid">' +
    '            <div><label style="font-size:11px;">SKU</label><input type="text" value="${v.sku}" onchange="variationsData[${idx}].sku = this.value"></div>' +
    '            <div><label style="font-size:11px;">Reg Price ($)</label><input type="number" step="0.01" value="${v.regular_price}" onchange="variationsData[${idx}].regular_price = this.value"></div>' +
    '            <div><label style="font-size:11px;">Sale Price ($)</label><input type="number" step="0.01" value="${v.sale_price}" onchange="variationsData[${idx}].sale_price = this.value"></div>' +
    '            <div><label style="font-size:11px;">Stock Qty</label><input type="number" value="${v.stock_quantity}" onchange="variationsData[${idx}].stock_quantity = this.value"></div>' +
    '            <div><label style="font-size:11px;">Status</label><select onchange="variationsData[${idx}].stock_status = this.value">' +
    '              <option value="instock" ${v.stock_status === "instock" ? "selected" : ""}>In stock</option>' +
    '              <option value="outofstock" ${v.stock_status === "outofstock" ? "selected" : ""}>Out</option>' +
    '            </select></div>' +
    '          </div>`;' +
    '        list.appendChild(card);' +
    '      });' +
    '    }' +
    '    function revsheet_remove_variation(idx) {' +
    '      variationsData.splice(idx, 1);' +
    '      revsheet_render_variations();' +
    '    }' +
    '    function revsheet_apply_bulk_var_price() {' +
    '      const p = document.getElementById("bulk-var-price").value.trim();' +
    '      if (!p) return;' +
    '      variationsData.forEach(v => { v.regular_price = p; });' +
    '      revsheet_render_variations();' +
    '    }' +
    '    function revsheet_submit_product() {' +
    '      const title = document.getElementById("p-title").value.trim();' +
    '      if (!title) {' +
    '        alert("Please enter a Product Name.");' +
    '        document.getElementById("p-title").focus();' +
    '        return;' +
    '      }' +
    '      const type = document.getElementById("p-type").value;' +
    '      const payload = {' +
    '        title: title,' +
    '        product_type: type,' +
    '        status: document.getElementById("p-status").value,' +
    '        sku: document.getElementById("p-sku").value.trim(),' +
    '        regular_price: document.getElementById("p-reg-price").value.trim(),' +
    '        sale_price: document.getElementById("p-sale-price").value.trim(),' +
    '        manage_stock: document.getElementById("p-manage-stock").checked,' +
    '        stock_quantity: document.getElementById("p-stock-qty").value.trim(),' +
    '        stock_status: document.getElementById("p-stock-status").value,' +
    '        weight: document.getElementById("p-weight").value.trim(),' +
    '        length: document.getElementById("p-length").value.trim(),' +
    '        width: document.getElementById("p-width").value.trim(),' +
    '        height: document.getElementById("p-height").value.trim(),' +
    '        categories: document.getElementById("p-cats").value.trim(),' +
    '        tags: document.getElementById("p-tags").value.trim(),' +
    '        image_url: document.getElementById("p-img").value.trim(),' +
    '        gallery_urls: document.getElementById("p-gallery").value.trim(),' +
    '        short_description: document.getElementById("p-short-desc").value.trim(),' +
    '        description: document.getElementById("p-full-desc").value.trim(),' +
    '        product_url: document.getElementById("p-ext-url") ? document.getElementById("p-ext-url").value.trim() : "",' +
    '        button_text: document.getElementById("p-ext-btn") ? document.getElementById("p-ext-btn").value.trim() : "",' +
    '        attributes: [],' +
    '        variations: []' +
    '      };' +
    '      if (type === "variable") {' +
    '        const attrRows = document.querySelectorAll("#attr-list .attr-row");' +
    '        attrRows.forEach(r => {' +
    '          const name = r.querySelector(".attr-name-input").value.trim();' +
    '          const rawVals = r.querySelector(".attr-val-input").value.trim();' +
    '          if (name && rawVals) {' +
    '            payload.attributes.push({ name, values: rawVals.split("|").map(v => v.trim()).filter(v => v.length > 0) });' +
    '          }' +
    '        });' +
    '        payload.variations = variationsData;' +
    '      }' +
    '      const msg = document.getElementById("wc-footer-msg");' +
    '      const seenSkus = new Set();' +
    '      if (payload.sku) seenSkus.add(payload.sku.toLowerCase());' +
    '      for (let i = 0; i < payload.variations.length; i++) {' +
    '        const vSku = (payload.variations[i].sku || "").trim();' +
    '        if (vSku) {' +
    '          const vKey = vSku.toLowerCase();' +
    '          if (seenSkus.has(vKey)) {' +
    '            msg.innerHTML = `<span style="color:#dc2626; font-weight:600;">✕ Duplicate SKU "${vSku}" on variation #${i + 1}. Every SKU must be unique.</span>`;' +
    '            return;' +
    '          }' +
    '          seenSkus.add(vKey);' +
    '        }' +
    '      }' +
    '      const btn = document.getElementById("btn-submit");' +
    '      btn.disabled = true;' +
    '      btn.innerHTML = `<span class="spinner"></span> Creating in WooCommerce...`;' +
    '      msg.innerHTML = "Communicating with Site...";' +
    '      google.script.run' +
    '        .withSuccessHandler(function(res) {' +
    '          btn.disabled = false;' +
    '          btn.innerHTML = "<span>🚀</span> Create Product in WooCommerce";' +
    '          if (res && res.success) {' +
    '            document.getElementById("wc-form-wrap").style.display = "none";' +
    '            document.getElementById("wc-success-wrap").style.display = "block";' +
    '            document.getElementById("success-details").innerHTML = `Product <strong>#${res.id} - ${res.title}</strong> (${res.type}) was created successfully!<br>Appended row to your active Google Sheet.` + (res.variation_count ? `<br>Generated <strong>${res.variation_count}</strong> variations.` : "");' +
    '            if (res.edit_url) document.getElementById("btn-view-wc").href = res.edit_url;' +
    '          } else {' +
    '            const errSpan = document.createElement("span");' +
    '            errSpan.style.color = "#dc2626";' +
    '            errSpan.style.fontWeight = "600";' +
    '            errSpan.textContent = "✕ Error: " + ((res && res.message) ? res.message : "Unknown error");' +
    '            msg.innerHTML = "";' +
    '            msg.appendChild(errSpan);' +
    '          }' +
    '        })' +
    '        .withFailureHandler(function(err) {' +
    '          btn.disabled = false;' +
    '          btn.innerHTML = "<span>🚀</span> Create Product in WooCommerce";' +
    '          msg.innerHTML = `<span style="color:#dc2626;">✕ Connection error: ${err.message}</span>`;' +
    '        })' +
    '        .revsheet_handle_create_product(payload);' +
    '    }' +
    '    function revsheet_reset_form() {' +
    '      document.getElementById("wc-success-wrap").style.display = "none";' +
    '      document.getElementById("wc-form-wrap").style.display = "flex";' +
    '      document.getElementById("p-title").value = "";' +
    '      document.getElementById("p-sku").value = "";' +
    '      document.getElementById("p-reg-price").value = "";' +
    '      document.getElementById("p-sale-price").value = "";' +
    '      document.getElementById("wc-footer-msg").innerHTML = "";' +
    '      variationsData = [];' +
    '      document.getElementById("var-list").innerHTML = "";' +
    '      document.getElementById("var-count").innerText = "0";' +
    '    }' +
    '  </script>' +
    '</body>' +
    '</html>';
}

/* [REVSHEET_UX_END:product] */

/* [REVSHEET_UX_START:order] */
// ============================================================================
// 12. DEDICATED WOOCOMMERCE ORDER CREATION UX (MODAL DIALOG & HANDLERS)
// ============================================================================

/**
 * Opens the WooCommerce Order Creation Dialog inside Google Sheets.
 */
function revsheet_show_create_order_modal() {
  try {
    const html = HtmlService.createHtmlOutput(revsheet_get_create_order_html())
      .setWidth(960)
      .setHeight(700)
      .setTitle("➕ Create Order - WooCommerce Data Sync");
    SpreadsheetApp.getUi().showModalDialog(html, "Create WooCommerce Order");
  } catch (e) {
    revsheet_notify("Failed to open Create Order modal: " + e.message, "Error");
  }
}

/**
 * Server-side Apps Script handler: Posts order to Site and appends to Sheet.
 *
 * @param {Object} orderData Order payload collected from modal dialog.
 * @return {Object} Result object.
 */
function revsheet_handle_create_order(orderData) {
  try {
    if (!orderData) {
      return { success: false, message: "Order data is required." };
    }
    if (!orderData.items || !Array.isArray(orderData.items) || orderData.items.length === 0) {
      return { success: false, message: "Cannot create order: at least one line item is required." };
    }

    const cleanBase = baseURL.replace(/\/+$/, "");
    const url = cleanBase + "/wp-json/revsheet/v1/action";

    const ss = SpreadsheetApp.getActiveSpreadsheet();
    let targetSheet = null;
    if (syncMode === "order" || syncMode === "orders") {
      targetSheet = ss.getSheetByName(sheetTab) || SpreadsheetApp.getActiveSheet();
    } else {
      targetSheet = ss.getSheetByName("Orders") || ss.getSheetByName("Order") || SpreadsheetApp.getActiveSheet();
    }

    let sheetHeaders = [];
    try {
      if (targetSheet) {
        const lastCol = Math.max(1, targetSheet.getLastColumn());
        const headerRow = targetSheet.getRange(1, 1, 1, lastCol).getValues()[0];
        sheetHeaders = headerRow.map(function (h) { return String(h || "").trim(); });
      }
    } catch (e) { }

    const sheetId = ss ? ss.getId() : "";
    const tabName = targetSheet ? targetSheet.getName() : sheetTab;

    const payload = {
      action: "create_order",
      mode: "order",
      token: accessToken,
      spreadsheet_id: sheetId,
      sheet_tab: tabName,
      headers: sheetHeaders,
      order: orderData
    };

    const headers = {
      "Content-Type": "application/json",
      "X-RevSheet-Token": accessToken,
      "Authorization": "Bearer " + accessToken,
      "X-RevSheet-Spreadsheet-Id": sheetId,
      "X-RevSheet-Sheet-Tab": tabName
    };

    const options = {
      method: "POST",
      contentType: "application/json",
      payload: JSON.stringify(payload),
      muteHttpExceptions: true,
      headers: headers
    };

    const response = UrlFetchApp.fetch(url, options);
    const code = response.getResponseCode();
    const content = response.getContentText();

    let resData;
    try {
      resData = JSON.parse(content);
    } catch (parseErr) {
      return { success: false, message: "Invalid server response (HTTP " + code + "): " + content.substring(0, 100) };
    }

    if (code === 200 && resData && resData.success) {
      // Append newly created order row to the active Google Sheet or Orders sheet
      try {
        if (targetSheet && resData.data) {
          revsheet_align_and_append_row(targetSheet, resData.data.row_data, resData.data.field_map, "order");
        }
      } catch (sheetErr) {
        Logger.log("Failed to append order row to sheet: " + sheetErr.message);
      }

      return {
        success: true,
        order_id: resData.data ? resData.data.order_id : 0,
        order_number: resData.data ? resData.data.order_number : "",
        status: resData.data ? resData.data.status : "",
        order_total: resData.data ? resData.data.order_total : "0.00",
        discount_total: resData.data ? resData.data.discount_total : "0.00",
        coupon_code: resData.data ? resData.data.coupon_code : "",
        currency: resData.data ? resData.data.currency : "",
        customer_name: resData.data ? resData.data.customer_name : "",
        item_count: resData.data ? resData.data.item_count : 0,
        edit_url: resData.data ? resData.data.edit_url : "",
        message: resData.message || "Order created successfully!"
      };
    } else {
      const errMsg = (resData && resData.message) ? resData.message : "Error creating order (HTTP " + code + ")";
      return { success: false, message: errMsg };
    }
  } catch (err) {
    return { success: false, message: "Connection error: " + err.message };
  }
}

/**
 * Server-side Apps Script handler: Validates coupon code with WooCommerce.
 *
 * @param {string} couponCode Coupon code to validate.
 * @return {Object} Validation result object.
 */
function revsheet_handle_validate_coupon(couponCode) {
  try {
    if (!couponCode) {
      return { success: false, message: "Please enter a coupon code." };
    }

    const cleanBase = baseURL.replace(/\/+$/, "");
    const url = cleanBase + "/wp-json/revsheet/v1/action";

    const payload = {
      action: "validate_coupon",
      code: String(couponCode).trim(),
      token: accessToken
    };

    const headers = {
      "Content-Type": "application/json",
      "X-RevSheet-Token": accessToken,
      "Authorization": "Bearer " + accessToken
    };

    const options = {
      method: "POST",
      contentType: "application/json",
      payload: JSON.stringify(payload),
      muteHttpExceptions: true,
      headers: headers
    };

    const response = UrlFetchApp.fetch(url, options);
    const code = response.getResponseCode();
    const content = response.getContentText();

    let resData;
    try {
      resData = JSON.parse(content);
    } catch (parseErr) {
      return { success: false, message: "Invalid server response (HTTP " + code + "): " + content.substring(0, 100) };
    }

    if (code === 200 && resData && resData.success && resData.data) {
      return {
        success: true,
        code: resData.data.code,
        discount_type: resData.data.discount_type,
        amount: resData.data.amount,
        description: resData.data.description || "",
        message: resData.message || "Coupon is valid."
      };
    } else {
      const errMsg = (resData && resData.message) ? resData.message : "Coupon is invalid (HTTP " + code + ")";
      return { success: false, message: errMsg };
    }
  } catch (err) {
    return { success: false, message: "Connection error: " + err.message };
  }
}

/**
 * Server-side Apps Script handler: Live search WooCommerce products & variations for Order Line Items.
 *
 * @param {string} query Search term (name, SKU, or ID).
 * @return {Object} Search results.
 */
function revsheet_handle_search_products(query) {
  try {
    const q = String(query || "").trim();
    if (!q) {
      return { success: true, products: [] };
    }

    const cleanBase = baseURL.replace(/\/+$/, "");
    const url = cleanBase + "/wp-json/revsheet/v1/action";

    const payload = {
      action: "search_products",
      query: q,
      token: accessToken
    };

    const headers = {
      "Content-Type": "application/json",
      "X-RevSheet-Token": accessToken,
      "Authorization": "Bearer " + accessToken
    };

    const options = {
      method: "POST",
      contentType: "application/json",
      payload: JSON.stringify(payload),
      muteHttpExceptions: true,
      headers: headers
    };

    const response = UrlFetchApp.fetch(url, options);
    const code = response.getResponseCode();
    const content = response.getContentText();

    let resData;
    try {
      resData = JSON.parse(content);
    } catch (e) {
      return { success: false, products: [], message: "Invalid server response (HTTP " + code + ")" };
    }

    if (code === 200 && resData && resData.success && resData.data) {
      return { success: true, products: resData.data.products || [] };
    }
    return { success: false, products: [], message: (resData && resData.message) ? resData.message : "Search failed" };
  } catch (err) {
    return { success: false, products: [], message: err.message };
  }
}

/**
 * Returns the HTML/CSS/JS template for the WooCommerce Order Creation UX Modal.
 *
 * @return {string}
 */
function revsheet_get_create_order_html() {
  return '<!DOCTYPE html>' +
    '<html>' +
    '<head>' +
    '  <base target="_top">' +
    '  <style>' +
    '    * { box-sizing: border-box; margin: 0; padding: 0; }' +
    '    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; background: #f0f0f1; color: #2c3338; font-size: 13px; line-height: 1.4; padding: 0; }' +
    '    .wc-wrap { display: flex; flex-direction: column; height: 100vh; }' +
    '    .wc-header { background: #fff; border-bottom: 1px solid #dcdcde; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; }' +
    '    .wc-header h2 { font-size: 16px; font-weight: 700; color: #7f54b3; display: flex; align-items: center; gap: 8px; }' +
    '    .wc-badge { background: #7f54b3; color: #fff; font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 10px; text-transform: uppercase; }' +
    '    .wc-top-bar { background: #fff; border-bottom: 1px solid #c3c4c7; padding: 12px 20px; display: flex; gap: 15px; align-items: center; flex-wrap: wrap; }' +
    '    .wc-top-field { display: flex; flex-direction: column; gap: 3px; }' +
    '    .wc-top-field label { font-size: 11px; font-weight: 600; color: #646970; text-transform: uppercase; }' +
    '    .wc-top-field select, .wc-top-field input { padding: 7px 10px; border: 1px solid #8c8f94; border-radius: 4px; font-size: 13px; background: #fff; font-weight: 500; }' +
    '    .wc-top-field select:focus, .wc-top-field input:focus { border-color: #7f54b3; }' +
    '    .wc-body { display: flex; flex: 1; overflow: hidden; background: #fff; }' +
    '    .wc-tabs-nav { width: 190px; background: #fafafa; border-right: 1px solid #dcdcde; display: flex; flex-direction: column; overflow-y: auto; }' +
    '    .wc-tab-btn { display: flex; align-items: center; gap: 8px; padding: 12px 14px; border: none; background: transparent; text-align: left; font-size: 12.5px; font-weight: 500; color: #50575e; cursor: pointer; border-bottom: 1px solid #f0f0f1; border-left: 3px solid transparent; transition: all 0.15s; }' +
    '    .wc-tab-btn:hover { background: #f6f7f7; color: #1d2327; }' +
    '    .wc-tab-btn.active { background: #fff; color: #7f54b3; font-weight: 700; border-left-color: #7f54b3; }' +
    '    .wc-tab-badge { background: #e2e8f0; color: #475569; font-size: 10px; font-weight: 700; padding: 1px 6px; border-radius: 8px; margin-left: auto; }' +
    '    .wc-tab-btn.active .wc-tab-badge { background: #7f54b3; color: #fff; }' +
    '    .wc-tab-content-area { flex: 1; padding: 18px 22px; overflow-y: auto; background: #fff; }' +
    '    .wc-tab-panel { display: none; }' +
    '    .wc-tab-panel.active { display: block; }' +
    '    .form-group { margin-bottom: 14px; }' +
    '    .form-row-2 { display: flex; gap: 14px; }' +
    '    .form-row-2 .form-group { flex: 1; }' +
    '    .form-row-3 { display: flex; gap: 12px; }' +
    '    .form-row-3 .form-group { flex: 1; }' +
    '    label { display: block; font-weight: 600; font-size: 12px; margin-bottom: 4px; color: #1d2327; }' +
    '    .form-desc { font-size: 11px; color: #646970; margin-top: 3px; }' +
    '    input[type="text"], input[type="number"], select, textarea { width: 100%; padding: 7px 10px; border: 1px solid #8c8f94; border-radius: 4px; font-size: 13px; outline: none; background: #fff; }' +
    '    input[type="text"]:focus, input[type="number"]:focus, select:focus, textarea:focus { border-color: #7f54b3; box-shadow: 0 0 0 1px #7f54b3; }' +
    '    textarea { resize: vertical; min-height: 65px; }' +
    '    .btn-secondary { background: #f0f0f1; border: 1px solid #8c8f94; color: #2c3338; padding: 5px 11px; border-radius: 4px; font-size: 11.5px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; }' +
    '    .btn-secondary:hover { background: #e0e0e0; }' +
    '    .btn-purple { background: #7f54b3; border: 1px solid #6c3fb5; color: #fff; padding: 6px 12px; border-radius: 4px; font-size: 12px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; }' +
    '    .btn-purple:hover { background: #6c3fb5; }' +
    '    .items-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }' +
    '    .items-table th { background: #f8fafc; border: 1px solid #e2e8f0; padding: 8px 10px; font-size: 11.5px; font-weight: 700; color: #475569; text-align: left; }' +
    '    .items-table td { border: 1px solid #e2e8f0; padding: 6px 8px; vertical-align: middle; }' +
    '    .items-table input { border: 1px solid #cbd5e1; padding: 6px 8px; border-radius: 3px; font-size: 12.5px; }' +
    '    .prod-search-wrap { position: relative; width: 100%; }' +
    '    .prod-search-dropdown { position: absolute; left: 0; right: 0; top: 100%; margin-top: 3px; background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; box-shadow: 0 10px 25px rgba(15,23,42,0.14); max-height: 210px; overflow-y: auto; z-index: 9999; }' +
    '    .prod-search-item { padding: 8px 10px; cursor: pointer; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; gap: 8px; font-size: 12px; }' +
    '    .prod-search-item:last-child { border-bottom: none; }' +
    '    .prod-search-item:hover { background: #f0fdf4; }' +
    '    .prod-search-meta { font-size: 11px; color: #64748b; margin-top: 2px; }' +
    '    .prod-search-price { font-weight: 700; color: #0F9D58; white-space: nowrap; font-size: 12.5px; }' +
    '    .prod-search-status { padding: 10px; font-size: 12px; color: #64748b; text-align: center; }' +
    '    .btn-remove-item { background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; border-radius: 4px; width: 28px; height: 28px; font-size: 14px; cursor: pointer; display: flex; align-items: center; justify-content: center; }' +
    '    .btn-remove-item:hover { background: #ef4444; color: #fff; }' +
    '    .totals-box { background: #fdf8ff; border: 1px solid #e9d5ff; border-radius: 6px; padding: 12px 16px; margin-top: 14px; display: flex; justify-content: flex-end; gap: 24px; align-items: center; }' +
    '    .totals-item { font-size: 12.5px; color: #50575e; }' +
    '    .totals-item strong { color: #1e293b; font-size: 13.5px; }' +
    '    .totals-item.grand-total { font-size: 14px; font-weight: 700; color: #7f54b3; border-left: 2px solid #d8b4fe; padding-left: 18px; }' +
    '    .totals-item.grand-total strong { font-size: 17px; color: #7f54b3; }' +
    '    .wc-footer { background: #fff; border-top: 1px solid #dcdcde; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; }' +
    '    .wc-footer-msg { font-size: 12.5px; color: #64748b; font-weight: 500; display: flex; align-items: center; gap: 8px; }' +
    '    .wc-footer-actions { display: flex; gap: 10px; align-items: center; }' +
    '    .btn-cancel { background: transparent; border: 1px solid #c3c4c7; color: #50575e; padding: 8px 15px; border-radius: 4px; font-size: 12.5px; font-weight: 600; cursor: pointer; }' +
    '    .btn-cancel:hover { background: #f6f7f7; color: #1d2327; }' +
    '    .btn-create { background: #7f54b3; border: none; color: #fff; padding: 8px 18px; border-radius: 4px; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 1px 2px rgba(0,0,0,0.1); }' +
    '    .btn-create:hover { background: #6c3fb5; }' +
    '    .btn-create:disabled { background: #cbd5e1; cursor: not-allowed; }' +
    '    .spinner { display: inline-block; width: 14px; height: 14px; border: 2px solid rgba(255,255,255,0.3); border-radius: 50%; border-top-color: #fff; animation: spin 0.8s linear infinite; }' +
    '    @keyframes spin { to { transform: rotate(360deg); } }' +
    '    .notice-box { background: #f8fafc; border-left: 3px solid #7f54b3; padding: 8px 12px; border-radius: 3px; font-size: 12px; margin-bottom: 14px; color: #475569; }' +
    '    .success-view { display: none; text-align: center; padding: 40px 20px; }' +
    '    .success-icon { width: 54px; height: 54px; background: #22c55e; color: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; margin: 0 auto 14px; }' +
    '    .success-title { font-size: 18px; font-weight: 700; color: #1e293b; margin-bottom: 6px; }' +
    '    .success-desc { font-size: 13px; color: #64748b; margin-bottom: 20px; line-height: 1.5; }' +
    '    .success-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; max-width: 440px; margin: 0 auto 20px; padding: 14px 18px; text-align: left; }' +
    '    .success-card-row { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #f1f5f9; font-size: 12.5px; }' +
    '    .success-card-row:last-child { border-bottom: none; }' +
    '    .success-card-label { color: #64748b; font-weight: 500; }' +
    '    .success-card-val { color: #1e293b; font-weight: 700; }' +
    '    .success-actions { display: flex; justify-content: center; gap: 10px; }' +
    '  </style>' +
    '</head>' +
    '<body>' +
    '  <div class="wc-wrap" id="wc-order-form-wrap">' +
    '    <div class="wc-header">' +
    '      <h2><span>🛒</span> WooCommerce Order Creator <span class="wc-badge">Sheet Sync</span></h2>' +
    '      <span style="font-size:12px; color:#646970;">Creates order in WooCommerce &amp; appends to Sheet</span>' +
    '    </div>' +
    '    <div class="wc-top-bar">' +
    '      <div class="wc-top-field">' +
    '        <label>Order Status</label>' +
    '        <select id="o-status">' +
    '          <option value="processing" selected>Processing</option>' +
    '          <option value="pending">Pending payment</option>' +
    '          <option value="on-hold">On hold</option>' +
    '          <option value="completed">Completed</option>' +
    '          <option value="cancelled">Cancelled</option>' +
    '          <option value="refunded">Refunded</option>' +
    '          <option value="failed">Failed</option>' +
    '        </select>' +
    '      </div>' +
    '      <div class="wc-top-field">' +
    '        <label>Currency</label>' +
    '        <input type="text" id="o-currency" value="USD" style="width:75px; text-transform:uppercase;">' +
    '      </div>' +
    '      <div class="wc-top-field">' +
    '        <label>Customer ID (Optional)</label>' +
    '        <input type="number" id="o-customer-id" placeholder="0 = Guest" style="width:110px;" min="0">' +
    '      </div>' +
    '    </div>' +
    '    <div class="wc-body">' +
    '      <div class="wc-tabs-nav">' +
    '        <button type="button" class="wc-tab-btn active" onclick="switchOrderTab(\'billing\', this)">' +
    '          <span>👤</span> Customer &amp; Billing' +
    '        </button>' +
    '        <button type="button" class="wc-tab-btn" onclick="switchOrderTab(\'shipping\', this)">' +
    '          <span>🚚</span> Shipping Details' +
    '        </button>' +
    '        <button type="button" class="wc-tab-btn" onclick="switchOrderTab(\'items\', this)">' +
    '          <span>📦</span> Line Items <span class="wc-tab-badge" id="tab-items-badge">1</span>' +
    '        </button>' +
    '        <button type="button" class="wc-tab-btn" onclick="switchOrderTab(\'payment\', this)">' +
    '          <span>📝</span> Shipping &amp; Notes' +
    '        </button>' +
    '      </div>' +
    '      <div class="wc-tab-content-area">' +
    '        <!-- Tab 1: Billing & Customer -->' +
    '        <div class="wc-tab-panel active" id="tab-panel-billing">' +
    '          <div class="notice-box">' +
    '            Enter customer billing information. This will be linked to the order and displayed on customer invoices.' +
    '          </div>' +
    '          <div class="form-row-2">' +
    '            <div class="form-group">' +
    '              <label>First Name</label>' +
    '              <input type="text" id="b-first-name" placeholder="John">' +
    '            </div>' +
    '            <div class="form-group">' +
    '              <label>Last Name</label>' +
    '              <input type="text" id="b-last-name" placeholder="Doe">' +
    '            </div>' +
    '          </div>' +
    '          <div class="form-row-2">' +
    '            <div class="form-group">' +
    '              <label>Email Address</label>' +
    '              <input type="text" id="b-email" placeholder="john.doe@example.com">' +
    '            </div>' +
    '            <div class="form-group">' +
    '              <label>Phone Number</label>' +
    '              <input type="text" id="b-phone" placeholder="+1 (555) 000-0000">' +
    '            </div>' +
    '          </div>' +
    '          <div class="form-group">' +
    '            <label>Company (Optional)</label>' +
    '            <input type="text" id="b-company" placeholder="Acme Corp">' +
    '          </div>' +
    '          <div class="form-row-2">' +
    '            <div class="form-group">' +
    '              <label>Address Line 1</label>' +
    '              <input type="text" id="b-addr1" placeholder="123 Main Street">' +
    '            </div>' +
    '            <div class="form-group">' +
    '              <label>Address Line 2 (Optional)</label>' +
    '              <input type="text" id="b-addr2" placeholder="Suite 400">' +
    '            </div>' +
    '          </div>' +
    '          <div class="form-row-3">' +
    '            <div class="form-group">' +
    '              <label>City</label>' +
    '              <input type="text" id="b-city" placeholder="New York">' +
    '            </div>' +
    '            <div class="form-group">' +
    '              <label>State / County / Region</label>' +
    '              <input type="text" id="b-state" placeholder="NY">' +
    '            </div>' +
    '            <div class="form-group">' +
    '              <label>Postcode / ZIP</label>' +
    '              <input type="text" id="b-postcode" placeholder="10001">' +
    '            </div>' +
    '          </div>' +
    '          <div class="form-group" style="max-width:300px;">' +
    '            <label>Country (Code or Name)</label>' +
    '            <input type="text" id="b-country" placeholder="US" value="US">' +
    '          </div>' +
    '        </div>' +
    '        <!-- Tab 2: Shipping Details -->' +
    '        <div class="wc-tab-panel" id="tab-panel-shipping">' +
    '          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">' +
    '            <div class="notice-box" style="margin-bottom:0; flex:1; margin-right:12px;">' +
    '              Shipping delivery address and notes for the fulfillment team.' +
    '            </div>' +
    '            <button type="button" class="btn-secondary" onclick="copyBillingToShipping()">' +
    '              <span>📋</span> Copy from Billing' +
    '            </button>' +
    '          </div>' +
    '          <div class="form-row-2">' +
    '            <div class="form-group">' +
    '              <label>Shipping First Name</label>' +
    '              <input type="text" id="s-first-name" placeholder="John">' +
    '            </div>' +
    '            <div class="form-group">' +
    '              <label>Shipping Last Name</label>' +
    '              <input type="text" id="s-last-name" placeholder="Doe">' +
    '            </div>' +
    '          </div>' +
    '          <div class="form-group">' +
    '            <label>Shipping Company (Optional)</label>' +
    '            <input type="text" id="s-company" placeholder="Acme Corp">' +
    '          </div>' +
    '          <div class="form-row-2">' +
    '            <div class="form-group">' +
    '              <label>Address Line 1</label>' +
    '              <input type="text" id="s-addr1" placeholder="123 Main Street">' +
    '            </div>' +
    '            <div class="form-group">' +
    '              <label>Address Line 2 (Optional)</label>' +
    '              <input type="text" id="s-addr2" placeholder="Suite 400">' +
    '            </div>' +
    '          </div>' +
    '          <div class="form-row-3">' +
    '            <div class="form-group">' +
    '              <label>City</label>' +
    '              <input type="text" id="s-city" placeholder="New York">' +
    '            </div>' +
    '            <div class="form-group">' +
    '              <label>State / County / Region</label>' +
    '              <input type="text" id="s-state" placeholder="NY">' +
    '            </div>' +
    '            <div class="form-group">' +
    '              <label>Postcode / ZIP</label>' +
    '              <input type="text" id="s-postcode" placeholder="10001">' +
    '            </div>' +
    '          </div>' +
    '          <div class="form-group" style="max-width:300px;">' +
    '            <label>Country (Code or Name)</label>' +
    '            <input type="text" id="s-country" placeholder="US" value="US">' +
    '          </div>' +
    '          <div class="form-group">' +
    '            <label>Customer Order Note</label>' +
    '            <textarea id="s-customer-note" placeholder="Special delivery instructions provided by customer..."></textarea>' +
    '            <div class="form-desc">This note is visible to the customer on order view &amp; emails.</div>' +
    '          </div>' +
    '        </div>' +
    '        <!-- Tab 3: Line Items -->' +
    '        <div class="wc-tab-panel" id="tab-panel-items">' +
    '          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">' +
    '            <span style="font-weight:700; color:#1e293b; font-size:13px;">Ordered Products / Line Items</span>' +
    '            <span style="font-size:11.5px; color:#64748b;">Search &amp; select products below to add</span>' +
    '          </div>' +
    '          <div class="prod-search-wrap" style="margin-bottom:12px;">' +
    '            <div style="display:flex; gap:6px;">' +
    '              <input type="text" id="o-product-search-bar" placeholder="🔍 Search WooCommerce product by Name, SKU, or ID (e.g. test, VAR-red-s1, 299)..." autocomplete="off" oninput="onTopProductSearchInput(this)" onfocus="onTopProductSearchFocus(this)" onkeydown="if(event.key===\'Enter\'){event.preventDefault();runTopProductSearch();}" style="flex:1; padding:8px 12px; border:1.5px solid #0F9D58; border-radius:6px; font-size:13px;">' +
    '              <button type="button" onclick="runTopProductSearch()" style="background:#0F9D58; color:#fff; border:none; border-radius:6px; padding:0 14px; font-size:12.5px; font-weight:600; cursor:pointer; white-space:nowrap;">🔍 Search</button>' +
    '            </div>' +
    '            <div id="o-top-search-dropdown" class="prod-search-dropdown" style="display:none;"></div>' +
    '          </div>' +
    '          <table class="items-table">' +
    '            <thead>' +
    '              <tr>' +
    '                <th style="width:38%;">Product / Item Name *</th>' +
    '                <th style="width:16%;">Product ID</th>' +
    '                <th style="width:18%;">Unit Price</th>' +
    '                <th style="width:14%;">Qty</th>' +
    '                <th style="width:14%;">Total</th>' +
    '                <th style="width:40px; text-align:center;"></th>' +
    '              </tr>' +
    '            </thead>' +
    '            <tbody id="order-items-tbody">' +
    '              <!-- Dynamic rows -->' +
    '            </tbody>' +
    '          </table>' +
    '          <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:12px; margin-top:12px; display:flex; gap:16px; align-items:flex-end; flex-wrap:wrap;">' +
    '            <div style="flex:1; min-width:180px;">' +
    '              <label style="display:block; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; margin-bottom:4px;">Coupon Code (Optional)</label>' +
    '              <div style="display:flex; gap:6px;">' +
    '                <input type="text" id="o-coupon-code" placeholder="e.g. SAVE20" style="flex:1; padding:7px 10px; border:1px solid #cbd5e1; border-radius:4px; font-size:13px; text-transform:uppercase;">' +
    '                <button type="button" id="btn-apply-coupon" onclick="applyCouponCode()" style="background:#7f54b3; color:#fff; border:none; border-radius:4px; padding:0 12px; font-size:12px; font-weight:600; cursor:pointer; white-space:nowrap;">Apply Coupon</button>' +
    '              </div>' +
    '              <div id="coupon-msg" style="font-size:11px; margin-top:4px;"></div>' +
    '            </div>' +
    '            <div style="flex:1; min-width:140px;">' +
    '              <label style="display:block; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; margin-bottom:4px;">Flat Discount ($)</label>' +
    '              <input type="number" id="o-flat-discount" value="0.00" step="0.01" min="0" placeholder="0.00" oninput="onFlatDiscountInput()" style="width:100%; padding:7px 10px; border:1px solid #cbd5e1; border-radius:4px; font-size:13px;">' +
    '              <div style="font-size:11px; color:#64748b; margin-top:4px;">Direct flat discount or applied coupon value.</div>' +
    '            </div>' +
    '          </div>' +
    '          <div class="totals-box">' +
    '            <div class="totals-item">Items Subtotal: <strong id="summary-items-total">$0.00</strong></div>' +
    '            <div class="totals-item" id="summary-discount-wrap" style="color:#dc2626; display:none;">Discount: <strong id="summary-discount-total" style="color:#dc2626;">-$0.00</strong></div>' +
    '            <div class="totals-item">Shipping: <strong id="summary-shipping-total">$0.00</strong></div>' +
    '            <div class="totals-item grand-total">Grand Total: <strong id="summary-grand-total">$0.00</strong></div>' +
    '          </div>' +
    '        </div>' +
    '        <!-- Tab 4: Payment & Notes -->' +
    '        <div class="wc-tab-panel" id="tab-panel-payment">' +
    '          <div class="form-row-2">' +
    '            <div class="form-group">' +
    '              <label>Shipping Method Title</label>' +
    '              <input type="text" id="o-shipping-method" placeholder="Standard Shipping / Flat Rate" value="Standard Shipping">' +
    '            </div>' +
    '            <div class="form-group">' +
    '              <label>Shipping Cost</label>' +
    '              <input type="number" id="o-shipping-cost" value="0.00" step="0.01" min="0" oninput="recalcOrderTotals()">' +
    '              <div class="form-desc">Added directly to the order grand total.</div>' +
    '            </div>' +
    '          </div>' +
    '          <div class="form-group">' +
    '            <label>Private Order Note (Internal Admin Note)</label>' +
    '            <textarea id="o-admin-note" placeholder="Internal notes for store managers (not visible to customer)..."></textarea>' +
    '          </div>' +
    '        </div>' +
    '      </div>' +
    '    </div>' +
    '    <div class="wc-footer">' +
    '      <div class="wc-footer-msg" id="wc-order-footer-msg"></div>' +
    '      <div class="wc-footer-actions">' +
    '        <button type="button" class="btn-cancel" onclick="google.script.host.close()">Cancel</button>' +
    '        <button type="button" class="btn-create" id="btn-submit-order" onclick="revsheet_submit_order()">' +
    '          <span>🚀</span> Create Order in WooCommerce' +
    '        </button>' +
    '      </div>' +
    '    </div>' +
    '  </div>' +
    '  <!-- Success View -->' +
    '  <div class="success-view" id="wc-order-success-wrap">' +
    '    <div class="success-icon">✓</div>' +
    '    <div class="success-title">Order Created Successfully!</div>' +
    '    <div class="success-desc">The order was placed in WooCommerce and automatically added to your Google Sheet.</div>' +
    '    <div class="success-card">' +
    '      <div class="success-card-row">' +
    '        <span class="success-card-label">Order Number:</span>' +
    '        <span class="success-card-val" id="succ-order-num">#0</span>' +
    '      </div>' +
    '      <div class="success-card-row">' +
    '        <span class="success-card-label">Status:</span>' +
    '        <span class="success-card-val" id="succ-order-status" style="text-transform:capitalize;">Processing</span>' +
    '      </div>' +
    '      <div class="success-card-row">' +
    '        <span class="success-card-label">Customer:</span>' +
    '        <span class="success-card-val" id="succ-order-cust">Guest</span>' +
    '      </div>' +
    '      <div class="success-card-row">' +
    '        <span class="success-card-label">Order Total:</span>' +
    '        <span class="success-card-val" id="succ-order-total" style="color:#7f54b3; font-size:14px;">$0.00</span>' +
    '      </div>' +
    '      <div class="success-card-row" id="succ-order-discount-wrap" style="display:none;">' +
    '        <span class="success-card-label">Discount:</span>' +
    '        <span class="success-card-val" id="succ-order-discount" style="color:#dc2626;">-$0.00</span>' +
    '      </div>' +
    '      <div class="success-card-row">' +
    '        <span class="success-card-label">Google Sheet:</span>' +
    '        <span class="success-card-val" style="color:#16a34a;">Row Appended ✓</span>' +
    '      </div>' +
    '    </div>' +
    '    <div class="success-actions">' +
    '      <a id="succ-order-link" href="#" target="_blank" class="btn-purple" style="text-decoration:none; padding:8px 16px;">' +
    '        <span>🔗</span> View Order in WooCommerce' +
    '      </a>' +
    '      <button type="button" class="btn-secondary" onclick="revsheet_reset_order_form()" style="padding:8px 16px;">' +
    '        <span>➕</span> Create Another Order' +
    '      </button>' +
    '      <button type="button" class="btn-cancel" onclick="google.script.host.close()" style="padding:8px 16px;">Close</button>' +
    '    </div>' +
    '  </div>' +
    '  <script>' +
    '    function switchOrderTab(tabId, btn) {' +
    '      document.querySelectorAll(".wc-tab-btn").forEach(b => b.classList.remove("active"));' +
    '      document.querySelectorAll(".wc-tab-panel").forEach(p => p.classList.remove("active"));' +
    '      btn.classList.add("active");' +
    '      const panel = document.getElementById("tab-panel-" + tabId);' +
    '      if (panel) panel.classList.add("active");' +
    '    }' +
    '    function copyBillingToShipping() {' +
    '      document.getElementById("s-first-name").value = document.getElementById("b-first-name").value;' +
    '      document.getElementById("s-last-name").value  = document.getElementById("b-last-name").value;' +
    '      document.getElementById("s-company").value    = document.getElementById("b-company").value;' +
    '      document.getElementById("s-addr1").value      = document.getElementById("b-addr1").value;' +
    '      document.getElementById("s-addr2").value      = document.getElementById("b-addr2").value;' +
    '      document.getElementById("s-city").value       = document.getElementById("b-city").value;' +
    '      document.getElementById("s-state").value      = document.getElementById("b-state").value;' +
    '      document.getElementById("s-postcode").value   = document.getElementById("b-postcode").value;' +
    '      document.getElementById("s-country").value    = document.getElementById("b-country").value;' +
    '      const msg = document.getElementById("wc-order-footer-msg");' +
    '      msg.innerHTML = \'<span style="color:#16a34a; font-weight:600;">✓ Copied billing address to shipping!</span>\';' +
    '      setTimeout(() => { if (msg.innerHTML.indexOf("Copied") !== -1) msg.innerHTML = ""; }, 3000);' +
    '    }' +
    '    function addOrderItemRow(name, id, price, qty) {' +
    '      const tbody = document.getElementById("order-items-tbody");' +
    '      const tr = document.createElement("tr");' +
    '      tr.className = "item-row";' +
    '      tr.innerHTML = ' +
    '        \'<td><input type="text" class="item-name" readonly placeholder="Select product from search above..." style="background:#f8fafc; color:#1e293b; cursor:not-allowed;" value="\' + (name || "") + \'"></td>\' +' +
    '        \'<td><input type="number" class="item-prod-id" readonly placeholder="ID" style="width:100%; background:#f8fafc; color:#64748b; cursor:not-allowed;" value="\' + (id || "") + \'"></td>\' +' +
    '        \'<td><input type="number" class="item-price" readonly step="0.01" min="0" placeholder="0.00" style="background:#f8fafc; color:#64748b; cursor:not-allowed;" value="\' + (price !== undefined ? price : "0.00") + \'"></td>\' +' +
    '        \'<td><input type="number" class="item-qty" min="1" step="1" value="\' + (qty || 1) + \'" oninput="recalcOrderTotals()"></td>\' +' +
    '        \'<td class="item-line-total" style="font-weight:600; text-align:right; padding-right:10px;">$0.00</td>\' +' +
    '        \'<td style="text-align:center;"><button type="button" class="btn-remove-item" onclick="removeOrderItemRow(this)">🗑</button></td>\';' +
    '      tbody.appendChild(tr);' +
    '      recalcOrderTotals();' +
    '    }' +
    '    let prodSearchTimers = new WeakMap();' +
    '    let prodSearchSeq = 0;' +
    '    function closeAllProductDropdowns(exceptEl) {' +
    '      document.querySelectorAll(".prod-search-dropdown").forEach(dd => {' +
    '        if (!exceptEl || dd !== exceptEl) dd.style.display = "none";' +
    '      });' +
    '    }' +
    '    document.addEventListener("click", function(e) {' +
    '      if (!e.target.closest(".prod-search-wrap")) closeAllProductDropdowns();' +
    '    });' +
    '    function onOrderItemSearchFocus(inputEl) {' +
    '      const wrap = inputEl.closest(".prod-search-wrap");' +
    '      const dd = wrap ? wrap.querySelector(".prod-search-dropdown") : null;' +
    '      if (dd && dd.innerHTML.trim() !== "" && inputEl.value.trim().length >= 2) {' +
    '        closeAllProductDropdowns(dd);' +
    '        dd.style.display = "block";' +
    '      }' +
    '    }' +
    '    function onOrderItemIdChange(idInput) {' +
    '      const rawId = (idInput.value || "").trim();' +
    '      if (!rawId) return;' +
    '      const row = idInput.closest("tr");' +
    '      google.script.run' +
    '        .withSuccessHandler(function(res) {' +
    '          const list = (res && res.success && Array.isArray(res.products)) ? res.products : [];' +
    '          const match = list.find(p => String(p.id) === String(rawId)) || list[0];' +
    '          if (match && row) {' +
    '            const nameIn = row.querySelector(".item-name");' +
    '            const prIn   = row.querySelector(".item-price");' +
    '            if (nameIn) nameIn.value = match.name || "";' +
    '            if (prIn)   prIn.value   = match.price || "0.00";' +
    '            recalcOrderTotals();' +
    '          }' +
    '        })' +
    '        .revsheet_handle_search_products(rawId);' +
    '    }' +
    '    let topSearchTimer = null;' +
    '    let topSearchSeq   = 0;' +
    '    function onTopProductSearchFocus(inputEl) {' +
    '      const dd = document.getElementById("o-top-search-dropdown");' +
    '      if (dd && dd.innerHTML.trim() !== "" && inputEl.value.trim().length >= 1) {' +
    '        closeAllProductDropdowns(dd);' +
    '        dd.style.display = "block";' +
    '      }' +
    '    }' +
    '    function onTopProductSearchInput(inputEl) {' +
    '      if (topSearchTimer) clearTimeout(topSearchTimer);' +
    '      const q = inputEl.value.trim();' +
    '      const dd = document.getElementById("o-top-search-dropdown");' +
    '      if (!dd) return;' +
    '      const minLen = /^\\d+$/.test(q) ? 1 : 2;' +
    '      if (q.length < minLen) {' +
    '        dd.style.display = "none";' +
    '        dd.innerHTML = "";' +
    '        return;' +
    '      }' +
    '      topSearchTimer = setTimeout(runTopProductSearch, 280);' +
    '    }' +
    '    function runTopProductSearch() {' +
    '      const inputEl = document.getElementById("o-product-search-bar");' +
    '      const dd      = document.getElementById("o-top-search-dropdown");' +
    '      if (!inputEl || !dd) return;' +
    '      const q = inputEl.value.trim();' +
    '      if (!q) { dd.style.display = "none"; return; }' +
    '      closeAllProductDropdowns(dd);' +
    '      dd.innerHTML = \'<div class="prod-search-status">Searching WooCommerce store...</div>\';' +
    '      dd.style.display = "block";' +
    '      const seq = ++topSearchSeq;' +
    '      google.script.run' +
    '        .withSuccessHandler(function(res) {' +
    '          if (seq !== topSearchSeq) return;' +
    '          const list = (res && res.success && Array.isArray(res.products)) ? res.products : [];' +
    '          if (!list.length) {' +
    '            dd.innerHTML = \'<div class="prod-search-status">No matching products found for "\' + q.replace(/</g, "&lt;") + \'".</div>\';' +
    '            return;' +
    '          }' +
    '          dd.innerHTML = "";' +
    '          list.forEach(function(p) {' +
    '            const item = document.createElement("div");' +
    '            item.className = "prod-search-item";' +
    '            const left = document.createElement("div");' +
    '            const titleEl = document.createElement("div");' +
    '            titleEl.style.fontWeight = "600";' +
    '            titleEl.style.color = "#1e293b";' +
    '            titleEl.textContent = p.name || ("Product #" + p.id);' +
    '            const metaEl = document.createElement("div");' +
    '            metaEl.className = "prod-search-meta";' +
    '            const parts = ["ID: #" + p.id];' +
    '            if (p.sku) parts.push("SKU: " + p.sku);' +
    '            if (p.type === "variation") parts.push("Variation");' +
    '            if (p.stock_status) parts.push(p.stock_status === "outofstock" ? "Out of stock" : "In stock");' +
    '            metaEl.textContent = parts.join(" • ");' +
    '            left.appendChild(titleEl);' +
    '            left.appendChild(metaEl);' +
    '            const rightWrap = document.createElement("div");' +
    '            rightWrap.style.display = "flex";' +
    '            rightWrap.style.alignItems = "center";' +
    '            rightWrap.style.gap = "8px";' +
    '            const priceEl = document.createElement("span");' +
    '            priceEl.className = "prod-search-price";' +
    '            priceEl.textContent = "$" + (p.price || "0.00");' +
    '            const addTag = document.createElement("span");' +
    '            addTag.style.cssText = "background:#0F9D58; color:#fff; font-size:11px; font-weight:600; padding:3px 8px; border-radius:4px;";' +
    '            addTag.textContent = "+ Add";' +
    '            rightWrap.appendChild(priceEl);' +
    '            rightWrap.appendChild(addTag);' +
    '            item.appendChild(left);' +
    '            item.appendChild(rightWrap);' +
    '            item.onmousedown = function(ev) {' +
    '              ev.preventDefault();' +
    '              addOrIncrementSearchedProduct(p);' +
    '              inputEl.value = "";' +
    '              dd.style.display = "none";' +
    '            };' +
    '            dd.appendChild(item);' +
    '          });' +
    '        })' +
    '        .withFailureHandler(function(err) {' +
    '          if (seq !== topSearchSeq) return;' +
    '          dd.innerHTML = \'<div class="prod-search-status" style="color:#dc2626;">Error: \' + (err && err.message ? err.message : "Search failed") + \'</div>\';' +
    '        })' +
    '        .revsheet_handle_search_products(q);' +
    '    }' +
    '    function addOrIncrementSearchedProduct(p) {' +
    '      const rows = Array.from(document.querySelectorAll("#order-items-tbody tr.item-row"));' +
    '      for (let i = 0; i < rows.length; i++) {' +
    '        const rId = rows[i].querySelector(".item-prod-id");' +
    '        if (rId && String(rId.value).trim() === String(p.id)) {' +
    '          const qIn = rows[i].querySelector(".item-qty");' +
    '          if (qIn) qIn.value = (parseInt(qIn.value, 10) || 1) + 1;' +
    '          recalcOrderTotals();' +
    '          return;' +
    '        }' +
    '      }' +
    '      if (rows.length === 1) {' +
    '        const n0 = rows[0].querySelector(".item-name");' +
    '        const id0 = rows[0].querySelector(".item-prod-id");' +
    '        if (n0 && !n0.value.trim() && (!id0 || !id0.value.trim())) {' +
    '          n0.value = p.name || "";' +
    '          if (id0) id0.value = p.id || "";' +
    '          const pr0 = rows[0].querySelector(".item-price");' +
    '          if (pr0) pr0.value = p.price || "0.00";' +
    '          recalcOrderTotals();' +
    '          return;' +
    '        }' +
    '      }' +
    '      addOrderItemRow(p.name || "", p.id || "", p.price || "0.00", 1);' +
    '    }' +
    '    function onOrderItemSearchInput(inputEl) {' +
    '      const wrap = inputEl.closest(".prod-search-wrap");' +
    '      const dd = wrap ? wrap.querySelector(".prod-search-dropdown") : null;' +
    '      if (!dd) return;' +
    '      const q = inputEl.value.trim();' +
    '      const prevTimer = prodSearchTimers.get(inputEl);' +
    '      if (prevTimer) clearTimeout(prevTimer);' +
    '      if (q.length < 2) {' +
    '        dd.style.display = "none";' +
    '        dd.innerHTML = "";' +
    '        return;' +
    '      }' +
    '      closeAllProductDropdowns(dd);' +
    '      dd.innerHTML = \'<div class="prod-search-status">Searching products...</div>\';' +
    '      dd.style.display = "block";' +
    '      const seq = ++prodSearchSeq;' +
    '      inputEl.dataset.searchSeq = String(seq);' +
    '      const t = setTimeout(function() {' +
    '        google.script.run' +
    '          .withSuccessHandler(function(res) {' +
    '            if (inputEl.dataset.searchSeq !== String(seq)) return;' +
    '            const list = (res && res.success && Array.isArray(res.products)) ? res.products : [];' +
    '            if (!list.length) {' +
    '              dd.innerHTML = \'<div class="prod-search-status">No matching products found.</div>\';' +
    '              return;' +
    '            }' +
    '            dd.innerHTML = "";' +
    '            list.forEach(function(p) {' +
    '              const item = document.createElement("div");' +
    '              item.className = "prod-search-item";' +
    '              const left = document.createElement("div");' +
    '              const titleEl = document.createElement("div");' +
    '              titleEl.style.fontWeight = "600";' +
    '              titleEl.style.color = "#1e293b";' +
    '              titleEl.textContent = p.name || ("Product #" + p.id);' +
    '              const metaEl = document.createElement("div");' +
    '              metaEl.className = "prod-search-meta";' +
    '              const parts = ["ID: #" + p.id];' +
    '              if (p.sku) parts.push("SKU: " + p.sku);' +
    '              if (p.type === "variation") parts.push("Variation");' +
    '              if (p.stock_status) parts.push(p.stock_status === "outofstock" ? "Out of stock" : "In stock");' +
    '              metaEl.textContent = parts.join(" • ");' +
    '              left.appendChild(titleEl);' +
    '              left.appendChild(metaEl);' +
    '              const right = document.createElement("div");' +
    '              right.className = "prod-search-price";' +
    '              right.textContent = "$" + (p.price || "0.00");' +
    '              item.appendChild(left);' +
    '              item.appendChild(right);' +
    '              item.onmousedown = function(ev) {' +
    '                ev.preventDefault();' +
    '                const row = inputEl.closest("tr");' +
    '                if (row) {' +
    '                  inputEl.value = p.name || "";' +
    '                  const idIn = row.querySelector(".item-prod-id");' +
    '                  const prIn = row.querySelector(".item-price");' +
    '                  if (idIn) idIn.value = p.id || "";' +
    '                  if (prIn) prIn.value = p.price || "0.00";' +
    '                  recalcOrderTotals();' +
    '                }' +
    '                dd.style.display = "none";' +
    '              };' +
    '              dd.appendChild(item);' +
    '            });' +
    '          })' +
    '          .withFailureHandler(function(err) {' +
    '            if (inputEl.dataset.searchSeq !== String(seq)) return;' +
    '            dd.innerHTML = \'<div class="prod-search-status" style="color:#dc2626;">Error: \' + (err && err.message ? err.message : "Search failed") + \'</div>\';' +
    '          })' +
    '          .revsheet_handle_search_products(q);' +
    '      }, 320);' +
    '      prodSearchTimers.set(inputEl, t);' +
    '    }' +
    '    function removeOrderItemRow(btn) {' +
    '      const row = btn.closest("tr");' +
    '      if (row) row.remove();' +
    '      const tbody = document.getElementById("order-items-tbody");' +
    '      if (tbody.children.length === 0) {' +
    '        addOrderItemRow();' +
    '      }' +
    '      recalcOrderTotals();' +
    '    }' +
    '    let isOrderSubmitting = false;' +
    '    function applyCouponCode() {' +
    '      const codeInput = document.getElementById("o-coupon-code");' +
    '      const code = (codeInput ? codeInput.value : "").trim();' +
    '      const msg = document.getElementById("coupon-msg");' +
    '      const btn = document.getElementById("btn-apply-coupon");' +
    '      if (!code) {' +
    '        if (msg) msg.innerHTML = \'<span style="color:#dc2626;">Please enter a coupon code.</span>\';' +
    '        return;' +
    '      }' +
    '      if (btn) { btn.disabled = true; btn.innerText = "Checking..."; }' +
    '      if (msg) msg.innerHTML = \'<span style="color:#64748b;">Validating coupon with WooCommerce...</span>\';' +
    '      google.script.run' +
    '        .withSuccessHandler(function(res) {' +
    '          if (btn) { btn.disabled = false; btn.innerText = "Apply Coupon"; }' +
    '          if (res && res.success) {' +
    '            const discType = res.discount_type || "fixed_cart";' +
    '            const amount   = parseFloat(res.amount) || 0;' +
    '            const subtotal = calculateItemsSubtotal();' +
    '            let calcDiscount = 0;' +
    '            if (discType === "percent") {' +
    '              calcDiscount = subtotal * (amount / 100);' +
    '            } else {' +
    '              calcDiscount = amount;' +
    '            }' +
    '            if (calcDiscount > subtotal) calcDiscount = subtotal;' +
    '            const discInput = document.getElementById("o-flat-discount");' +
    '            if (discInput) discInput.value = calcDiscount.toFixed(2);' +
    '            const displayAmount = (discType === "percent") ? (amount + "%") : ("$" + amount.toFixed(2));' +
    '            if (msg) msg.innerHTML = \'<span style="color:#16a34a; font-weight:600;">✓ Coupon applied: \' + res.code + \' (\' + displayAmount + \' off)</span>\';' +
    '            recalcOrderTotals();' +
    '          } else {' +
    '            if (msg) msg.innerHTML = \'<span style="color:#dc2626;">✕ \' + (res ? res.message : "Coupon is invalid.") + \'</span>\';' +
    '          }' +
    '        })' +
    '        .withFailureHandler(function(err) {' +
    '          if (btn) { btn.disabled = false; btn.innerText = "Apply Coupon"; }' +
    '          if (msg) msg.innerHTML = \'<span style="color:#dc2626;">✕ Error validating coupon: \' + err.message + \'</span>\';' +
    '        })' +
    '        .revsheet_handle_validate_coupon(code);' +
    '    }' +
    '    function onFlatDiscountInput() {' +
    '      const discInput = document.getElementById("o-flat-discount");' +
    '      let val = parseFloat(discInput ? discInput.value : 0) || 0;' +
    '      if (val < 0) {' +
    '        if (discInput) discInput.value = "0.00";' +
    '      }' +
    '      recalcOrderTotals();' +
    '    }' +
    '    function calculateItemsSubtotal() {' +
    '      const rows = document.querySelectorAll("#order-items-tbody tr.item-row");' +
    '      let subtotal = 0;' +
    '      rows.forEach(r => {' +
    '        const pInput = r.querySelector(".item-price");' +
    '        const qInput = r.querySelector(".item-qty");' +
    '        const price  = parseFloat(pInput ? pInput.value : 0) || 0;' +
    '        const qty    = parseInt(qInput ? qInput.value : 1, 10) || 1;' +
    '        subtotal += (price * qty);' +
    '      });' +
    '      return subtotal;' +
    '    }' +
    '    function recalcOrderTotals() {' +
    '      const rows = document.querySelectorAll("#order-items-tbody tr.item-row");' +
    '      let subtotal = 0;' +
    '      let count = 0;' +
    '      rows.forEach(r => {' +
    '        const pInput = r.querySelector(".item-price");' +
    '        const qInput = r.querySelector(".item-qty");' +
    '        const tCell  = r.querySelector(".item-line-total");' +
    '        const price  = parseFloat(pInput ? pInput.value : 0) || 0;' +
    '        const qty    = parseInt(qInput ? qInput.value : 1, 10) || 1;' +
    '        const total  = price * qty;' +
    '        subtotal += total;' +
    '        count += qty;' +
    '        if (tCell) tCell.innerText = "$" + total.toFixed(2);' +
    '      });' +
    '      const shipInput = document.getElementById("o-shipping-cost");' +
    '      const shipping  = parseFloat(shipInput ? shipInput.value : 0) || 0;' +
    '      const discInput = document.getElementById("o-flat-discount");' +
    '      let discount    = parseFloat(discInput ? discInput.value : 0) || 0;' +
    '      if (discount < 0) discount = 0;' +
    '      const grandTotal = Math.max(0, subtotal + shipping - discount);' +
    '      const badge = document.getElementById("tab-items-badge");' +
    '      if (badge) badge.innerText = rows.length;' +
    '      const subDisplay = document.getElementById("summary-items-total");' +
    '      if (subDisplay) subDisplay.innerText = "$" + subtotal.toFixed(2);' +
    '      const shipDisplay = document.getElementById("summary-shipping-total");' +
    '      if (shipDisplay) shipDisplay.innerText = "$" + shipping.toFixed(2);' +
    '      const discWrap = document.getElementById("summary-discount-wrap");' +
    '      const discDisplay = document.getElementById("summary-discount-total");' +
    '      if (discWrap && discDisplay) {' +
    '        if (discount > 0) {' +
    '          discWrap.style.display = "flex";' +
    '          discDisplay.innerText = "-$" + discount.toFixed(2);' +
    '        } else {' +
    '          discWrap.style.display = "none";' +
    '        }' +
    '      }' +
    '      const grandDisplay = document.getElementById("summary-grand-total");' +
    '      if (grandDisplay) grandDisplay.innerText = "$" + grandTotal.toFixed(2);' +
    '    }' +
    '    function revsheet_submit_order() {' +
    '      if (isOrderSubmitting) {' +
    '        return;' +
    '      }' +
    '      const btn = document.getElementById("btn-submit-order");' +
    '      const msg = document.getElementById("wc-order-footer-msg");' +
    '      if (btn && btn.disabled) {' +
    '        return;' +
    '      }' +
    '      const rows = document.querySelectorAll("#order-items-tbody tr.item-row");' +
    '      const items = [];' +
    '      for (let i = 0; i < rows.length; i++) {' +
    '        const r = rows[i];' +
    '        const name = (r.querySelector(".item-name").value || "").trim();' +
    '        const pid  = parseInt(r.querySelector(".item-prod-id").value, 10) || 0;' +
    '        const price = parseFloat(r.querySelector(".item-price").value) || 0;' +
    '        const qty   = parseInt(r.querySelector(".item-qty").value, 10) || 1;' +
    '        if (name || pid) {' +
    '          items.push({' +
    '            name: name,' +
    '            product_id: pid,' +
    '            price: price,' +
    '            quantity: qty,' +
    '            total: price * qty' +
    '          });' +
    '        }' +
    '      }' +
    '      if (items.length === 0) {' +
    '        msg.innerHTML = \'<span style="color:#dc2626; font-weight:600;">✕ Please add at least 1 item with a product name.</span>\';' +
    '        switchOrderTab("items", document.querySelectorAll(".wc-tab-btn")[2]);' +
    '        return;' +
    '      }' +
    '      isOrderSubmitting = true;' +
    '      const couponVal   = (document.getElementById("o-coupon-code") ? document.getElementById("o-coupon-code").value : "").trim();' +
    '      const discountVal = parseFloat(document.getElementById("o-flat-discount") ? document.getElementById("o-flat-discount").value : 0) || 0;' +
    '      const payload = {' +
    '        status: document.getElementById("o-status").value,' +
    '        currency: document.getElementById("o-currency").value || "USD",' +
    '        customer_id: parseInt(document.getElementById("o-customer-id").value, 10) || 0,' +
    '        coupon_code: couponVal,' +
    '        discount_amount: discountVal,' +
    '        billing: {' +
    '          first_name: document.getElementById("b-first-name").value.trim(),' +
    '          last_name:  document.getElementById("b-last-name").value.trim(),' +
    '          company:    document.getElementById("b-company").value.trim(),' +
    '          email:      document.getElementById("b-email").value.trim(),' +
    '          phone:      document.getElementById("b-phone").value.trim(),' +
    '          address_1:  document.getElementById("b-addr1").value.trim(),' +
    '          address_2:  document.getElementById("b-addr2").value.trim(),' +
    '          city:       document.getElementById("b-city").value.trim(),' +
    '          state:      document.getElementById("b-state").value.trim(),' +
    '          postcode:   document.getElementById("b-postcode").value.trim(),' +
    '          country:    document.getElementById("b-country").value.trim()' +
    '        },' +
    '        shipping: {' +
    '          first_name: document.getElementById("s-first-name").value.trim(),' +
    '          last_name:  document.getElementById("s-last-name").value.trim(),' +
    '          company:    document.getElementById("s-company").value.trim(),' +
    '          address_1:  document.getElementById("s-addr1").value.trim(),' +
    '          address_2:  document.getElementById("s-addr2").value.trim(),' +
    '          city:       document.getElementById("s-city").value.trim(),' +
    '          state:      document.getElementById("s-state").value.trim(),' +
    '          postcode:   document.getElementById("s-postcode").value.trim(),' +
    '          country:    document.getElementById("s-country").value.trim()' +
    '        },' +
    '        customer_note: document.getElementById("s-customer-note").value.trim(),' +
    '        admin_note:    document.getElementById("o-admin-note").value.trim(),' +
    '        shipping_method_title: document.getElementById("o-shipping-method").value.trim(),' +
    '        shipping_cost: parseFloat(document.getElementById("o-shipping-cost").value) || 0,' +
    '        items: items' +
    '      };' +
    '      btn.disabled = true;' +
    '      btn.innerHTML = \'<span class="spinner"></span> Creating Order...\';' +
    '      msg.innerHTML = \'<span style="color:#64748b;">Submitting order to WooCommerce...</span>\';' +
    '      google.script.run' +
    '        .withSuccessHandler(function(res) {' +
    '          isOrderSubmitting = false;' +
    '          btn.disabled = false;' +
    '          btn.innerHTML = \'<span>🚀</span> Create Order in WooCommerce\';' +
    '          if (res && res.success) {' +
    '            document.getElementById("wc-order-form-wrap").style.display = "none";' +
    '            document.getElementById("wc-order-success-wrap").style.display = "block";' +
    '            document.getElementById("succ-order-num").innerText = "#" + (res.order_number || res.order_id);' +
    '            document.getElementById("succ-order-status").innerText = res.status || "processing";' +
    '            document.getElementById("succ-order-cust").innerText = res.customer_name || "Guest";' +
    '            document.getElementById("succ-order-total").innerText = (res.currency || "$") + " " + res.order_total;' +
    '            if (res.discount_total && parseFloat(res.discount_total) > 0) {' +
    '              const dWrap = document.getElementById("succ-order-discount-wrap");' +
    '              const dVal  = document.getElementById("succ-order-discount");' +
    '              if (dWrap && dVal) {' +
    '                dWrap.style.display = "flex";' +
    '                dVal.innerText = "-" + (res.currency || "$") + " " + parseFloat(res.discount_total).toFixed(2);' +
    '              }' +
    '            } else {' +
    '              const dWrap = document.getElementById("succ-order-discount-wrap");' +
    '              if (dWrap) dWrap.style.display = "none";' +
    '            }' +
    '            if (res.edit_url) {' +
    '              const link = document.getElementById("succ-order-link");' +
    '              link.href = res.edit_url;' +
    '              link.style.display = "inline-flex";' +
    '            }' +
    '          } else {' +
    '            msg.innerHTML = \'<span style="color:#dc2626;">✕ Error: \' + (res ? res.message : "Unknown error") + \'</span>\';' +
    '          }' +
    '        })' +
    '        .withFailureHandler(function(err) {' +
    '          isOrderSubmitting = false;' +
    '          btn.disabled = false;' +
    '          btn.innerHTML = \'<span>🚀</span> Create Order in WooCommerce\';' +
    '          msg.innerHTML = \'<span style="color:#dc2626;">✕ Connection error: \' + err.message + \'</span>\';' +
    '        })' +
    '        .revsheet_handle_create_order(payload);' +
    '    }' +
    '    function revsheet_reset_order_form() {' +
    '      isOrderSubmitting = false;' +
    '      document.getElementById("wc-order-success-wrap").style.display = "none";' +
    '      document.getElementById("wc-order-form-wrap").style.display = "flex";' +
    '      document.getElementById("order-items-tbody").innerHTML = "";' +
    '      addOrderItemRow();' +
    '      document.getElementById("wc-order-footer-msg").innerHTML = "";' +
    '      document.getElementById("o-coupon-code").value = "";' +
    '      document.getElementById("o-flat-discount").value = "0.00";' +
    '      document.getElementById("coupon-msg").innerHTML = "";' +
    '      document.getElementById("b-first-name").value = "";' +
    '      document.getElementById("b-last-name").value = "";' +
    '      document.getElementById("b-email").value = "";' +
    '      document.getElementById("b-phone").value = "";' +
    '      document.getElementById("b-company").value = "";' +
    '      document.getElementById("b-addr1").value = "";' +
    '      document.getElementById("b-addr2").value = "";' +
    '      document.getElementById("b-city").value = "";' +
    '      document.getElementById("b-state").value = "";' +
    '      document.getElementById("b-postcode").value = "";' +
    '      document.getElementById("s-first-name").value = "";' +
    '      document.getElementById("s-last-name").value = "";' +
    '      document.getElementById("s-company").value = "";' +
    '      document.getElementById("s-addr1").value = "";' +
    '      document.getElementById("s-addr2").value = "";' +
    '      document.getElementById("s-city").value = "";' +
    '      document.getElementById("s-state").value = "";' +
    '      document.getElementById("s-postcode").value = "";' +
    '      document.getElementById("s-customer-note").value = "";' +
    '      document.getElementById("o-admin-note").value = "";' +
    '      document.getElementById("o-shipping-cost").value = "0.00";' +
    '      recalcOrderTotals();' +
    '    }' +
    '    window.onload = function() {' +
    '      addOrderItemRow();' +
    '    };' +
    '  </script>' +
    '</body>' +
    '</html>';
}


/* [REVSHEET_UX_END:order] */

/* [REVSHEET_UX_START:post] */
// ============================================================================
// 13. DEDICATED Site Post Creation UX (MODAL DIALOG & HANDLERS)
// ============================================================================

/**
 * Opens the Site Post Creation Dialog inside Google Sheets.
 */
function revsheet_show_create_post_modal() {
  try {
    const html = HtmlService.createHtmlOutput(revsheet_get_create_post_html())
      .setWidth(960)
      .setHeight(700)
      .setTitle("➕ Create Post - Site Data Sync");
    SpreadsheetApp.getUi().showModalDialog(html, "Create Site Post");
  } catch (e) {
    revsheet_notify("Failed to open Create Post modal: " + e.message, "Error");
  }
}

/**
 * Server-side Apps Script handler: Posts post to Site and appends to Sheet.
 *
 * @param {Object} postData Post payload collected from modal dialog.
 * @return {Object} Result object.
 */
function revsheet_handle_create_post(postData) {
  try {
    if (!postData || !postData.title) {
      return { success: false, message: "Post title is required." };
    }

    const cleanBase = baseURL.replace(/\/+$/, "");
    const url = cleanBase + "/wp-json/revsheet/v1/action";

    const ss = SpreadsheetApp.getActiveSpreadsheet();
    let targetSheet = null;
    if (syncMode === "post" || syncMode === "posts") {
      targetSheet = ss.getSheetByName(sheetTab) || SpreadsheetApp.getActiveSheet();
    } else {
      targetSheet = ss.getSheetByName("Posts") || ss.getSheetByName("Post") || SpreadsheetApp.getActiveSheet();
    }

    let sheetHeaders = [];
    try {
      if (targetSheet) {
        const lastCol = Math.max(1, targetSheet.getLastColumn());
        const headerRow = targetSheet.getRange(1, 1, 1, lastCol).getValues()[0];
        sheetHeaders = headerRow.map(function (h) { return String(h || "").trim(); });
      }
    } catch (e) { }

    const sheetId = ss ? ss.getId() : "";
    const tabName = targetSheet ? targetSheet.getName() : sheetTab;

    const payload = {
      action: "create_post",
      mode: "post",
      token: accessToken,
      spreadsheet_id: sheetId,
      sheet_tab: tabName,
      headers: sheetHeaders,
      post: postData
    };

    const headers = {
      "Content-Type": "application/json",
      "X-RevSheet-Token": accessToken,
      "Authorization": "Bearer " + accessToken,
      "X-RevSheet-Spreadsheet-Id": sheetId,
      "X-RevSheet-Sheet-Tab": tabName
    };

    const options = {
      method: "POST",
      contentType: "application/json",
      payload: JSON.stringify(payload),
      muteHttpExceptions: true,
      headers: headers
    };

    const response = UrlFetchApp.fetch(url, options);
    const code = response.getResponseCode();
    const content = response.getContentText();

    let resData;
    try {
      resData = JSON.parse(content);
    } catch (parseErr) {
      return { success: false, message: "Invalid server response (HTTP " + code + "): " + content.substring(0, 100) };
    }

    if (code === 200 && resData && resData.success) {
      // Append newly created post row to the active Google Sheet or Posts sheet
      try {
        if (targetSheet && resData.data) {
          revsheet_align_and_append_row(targetSheet, resData.data.row_data, resData.data.field_map, "post");
        }
      } catch (sheetErr) {
        Logger.log("Failed to append post row to sheet: " + sheetErr.message);
      }

      return {
        success: true,
        post_id: resData.data ? resData.data.post_id : 0,
        post_title: resData.data ? resData.data.post_title : "",
        post_type: resData.data ? resData.data.post_type : "post",
        post_status: resData.data ? resData.data.post_status : "publish",
        edit_url: resData.data ? resData.data.edit_url : "",
        permalink: resData.data ? resData.data.permalink : "",
        message: resData.message || "Post created successfully!"
      };
    } else {
      const errMsg = (resData && resData.message) ? resData.message : "Error creating post (HTTP " + code + ")";
      return { success: false, message: errMsg };
    }
  } catch (err) {
    return { success: false, message: "Connection error: " + err.message };
  }
}

/**
 * Returns the HTML/CSS/JS template for the Site Post Creation UX Modal.
 *
 * @return {string}
 */
function revsheet_get_create_post_html() {
  return '<!DOCTYPE html>' +
    '<html>' +
    '<head>' +
    '  <base target="_top">' +
    '  <style>' +
    '    * { box-sizing: border-box; margin: 0; padding: 0; }' +
    '    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; background: #f0f0f1; color: #2c3338; font-size: 13px; line-height: 1.4; padding: 0; }' +
    '    .wp-wrap { display: flex; flex-direction: column; height: 100vh; }' +
    '    .wp-header { background: #fff; border-bottom: 1px solid #dcdcde; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; }' +
    '    .wp-header h2 { font-size: 16px; font-weight: 700; color: #0F9D58; display: flex; align-items: center; gap: 8px; }' +
    '    .wp-badge { background: #0F9D58; color: #fff; font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 10px; text-transform: uppercase; }' +
    '    .wp-top-bar { background: #fff; border-bottom: 1px solid #c3c4c7; padding: 12px 20px; display: flex; gap: 15px; align-items: center; }' +
    '    .wp-title-box { flex: 1; }' +
    '    .wp-title-box input { width: 100%; font-size: 15px; font-weight: 600; padding: 8px 12px; border: 1px solid #8c8f94; border-radius: 4px; outline: none; }' +
    '    .wp-title-box input:focus { border-color: #0F9D58; box-shadow: 0 0 0 1px #0F9D58; }' +
    '    .wp-top-field { display: flex; flex-direction: column; gap: 3px; }' +
    '    .wp-top-field label { font-size: 11px; font-weight: 600; color: #646970; text-transform: uppercase; }' +
    '    .wp-top-field select { padding: 8px 10px; border: 1px solid #8c8f94; border-radius: 4px; font-size: 13px; background: #fff; font-weight: 500; cursor: pointer; }' +
    '    .wp-top-field select:focus { border-color: #0F9D58; }' +
    '    .wp-body { display: flex; flex: 1; overflow: hidden; background: #fff; }' +
    '    .wp-tabs-nav { width: 180px; background: #fafafa; border-right: 1px solid #dcdcde; display: flex; flex-direction: column; overflow-y: auto; }' +
    '    .wp-tab-btn { display: flex; align-items: center; gap: 8px; padding: 11px 14px; border: none; background: transparent; text-align: left; font-size: 12.5px; font-weight: 500; color: #50575e; cursor: pointer; border-bottom: 1px solid #f0f0f1; border-left: 3px solid transparent; transition: all 0.15s; }' +
    '    .wp-tab-btn:hover { background: #f6f7f7; color: #1d2327; }' +
    '    .wp-tab-btn.active { background: #fff; color: #0F9D58; font-weight: 700; border-left-color: #0F9D58; }' +
    '    .wp-tab-content-area { flex: 1; padding: 18px 22px; overflow-y: auto; background: #fff; }' +
    '    .wp-tab-panel { display: none; }' +
    '    .wp-tab-panel.active { display: block; }' +
    '    .form-group { margin-bottom: 14px; }' +
    '    .form-row-2 { display: flex; gap: 14px; }' +
    '    .form-row-2 .form-group { flex: 1; }' +
    '    label { display: block; font-weight: 600; font-size: 12px; margin-bottom: 4px; color: #1d2327; }' +
    '    .form-desc { font-size: 11px; color: #646970; margin-top: 3px; }' +
    '    input[type="text"], input[type="number"], select, textarea { width: 100%; padding: 7px 10px; border: 1px solid #8c8f94; border-radius: 4px; font-size: 13px; outline: none; background: #fff; }' +
    '    input[type="text"]:focus, select:focus, textarea:focus { border-color: #0F9D58; box-shadow: 0 0 0 1px #0F9D58; }' +
    '    textarea { resize: vertical; min-height: 100px; font-family: inherit; }' +
    '    .wp-footer { background: #fff; border-top: 1px solid #dcdcde; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; }' +
    '    .wp-footer-msg { font-size: 12.5px; color: #64748b; font-weight: 500; display: flex; align-items: center; gap: 8px; }' +
    '    .wp-footer-actions { display: flex; gap: 10px; align-items: center; }' +
    '    .btn-cancel { background: transparent; border: 1px solid #c3c4c7; color: #50575e; padding: 8px 15px; border-radius: 4px; font-size: 12.5px; font-weight: 600; cursor: pointer; }' +
    '    .btn-cancel:hover { background: #f6f7f7; color: #1d2327; }' +
    '    .btn-create-wp { background: #0F9D58; border: none; color: #fff; padding: 8px 18px; border-radius: 4px; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }' +
    '    .btn-create-wp:hover { background: #0B8043; }' +
    '    .btn-create-wp:disabled { background: #cbd5e1; cursor: not-allowed; }' +
    '    .spinner { display: inline-block; width: 14px; height: 14px; border: 2px solid rgba(255,255,255,0.3); border-radius: 50%; border-top-color: #fff; animation: spin 0.8s linear infinite; }' +
    '    @keyframes spin { to { transform: rotate(360deg); } }' +
    '    .img-preview { width: 100px; height: 100px; object-fit: cover; border-radius: 4px; border: 1px solid #cbd5e1; margin-top: 8px; display: none; }' +
    '    .success-view { display: none; text-align: center; padding: 40px 20px; }' +
    '    .success-icon { width: 54px; height: 54px; background: #22c55e; color: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; margin: 0 auto 14px; }' +
    '    .success-title { font-size: 18px; font-weight: 700; color: #1e293b; margin-bottom: 6px; }' +
    '    .success-desc { font-size: 13px; color: #64748b; margin-bottom: 20px; line-height: 1.5; }' +
    '    .success-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; max-width: 440px; margin: 0 auto 20px; padding: 14px 18px; text-align: left; }' +
    '    .success-card-row { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #f1f5f9; font-size: 12.5px; }' +
    '    .success-card-row:last-child { border-bottom: none; }' +
    '    .success-actions { display: flex; justify-content: center; gap: 10px; }' +
    '  </style>' +
    '</head>' +
    '<body>' +
    '  <div class="wp-wrap" id="wp-post-form-wrap">' +
    '    <div class="wp-header">' +
    '      <h2><span>📝</span> Site Post Creator <span class="wp-badge">Sheet Sync</span></h2>' +
    '      <span style="font-size:12px; color:#646970;">Creates post in Site &amp; appends to Sheet</span>' +
    '    </div>' +
    '    <div class="wp-top-bar">' +
    '      <div class="wp-title-box">' +
    '        <input type="text" id="post-title" placeholder="Add post title..." required>' +
    '      </div>' +
    '      <div class="wp-top-field">' +
    '        <label>Status</label>' +
    '        <select id="post-status">' +
    '          <option value="publish" selected>Publish</option>' +
    '          <option value="draft">Draft</option>' +
    '          <option value="pending">Pending Review</option>' +
    '          <option value="private">Private</option>' +
    '        </select>' +
    '      </div>' +
    '      <div class="wp-top-field">' +
    '        <label>Type</label>' +
    '        <select id="post-type">' +
    '          <option value="post" selected>Post</option>' +
    '          <option value="page">Page</option>' +
    '        </select>' +
    '      </div>' +
    '    </div>' +
    '    <div class="wp-body">' +
    '      <div class="wp-tabs-nav">' +
    '        <button type="button" class="wp-tab-btn active" onclick="switchPostTab(\'content\', this)">' +
    '          <span>📄</span> Content &amp; Excerpt' +
    '        </button>' +
    '        <button type="button" class="wp-tab-btn" onclick="switchPostTab(\'taxonomy\', this)">' +
    '          <span>🏷️</span> Categories &amp; Tags' +
    '        </button>' +
    '        <button type="button" class="wp-tab-btn" onclick="switchPostTab(\'media\', this)">' +
    '          <span>🖼️</span> Featured Image' +
    '        </button>' +
    '      </div>' +
    '      <div class="wp-tab-content-area">' +
    '        <!-- Tab 1: Content -->' +
    '        <div class="wp-tab-panel active" id="tab-panel-post-content">' +
    '          <div class="form-group">' +
    '            <label>Post Content</label>' +
    '            <textarea id="post-content" placeholder="Write or paste your post content here (supports HTML or plain text)..." style="min-height:220px;"></textarea>' +
    '          </div>' +
    '          <div class="form-group">' +
    '            <label>Post Excerpt</label>' +
    '            <textarea id="post-excerpt" placeholder="Write an excerpt (optional summary)..." style="min-height:75px;"></textarea>' +
    '          </div>' +
    '          <div class="form-group">' +
    '            <label>Post Slug (URL Slug)</label>' +
    '            <input type="text" id="post-slug" placeholder="e.g. my-awesome-post (optional)">' +
    '            <div class="form-desc">Leave empty to automatically generate from post title.</div>' +
    '          </div>' +
    '        </div>' +
    '        <!-- Tab 2: Taxonomies -->' +
    '        <div class="wp-tab-panel" id="tab-panel-post-taxonomy">' +
    '          <div class="form-group">' +
    '            <label>Categories</label>' +
    '            <input type="text" id="post-categories" placeholder="e.g. News, Updates, Technology (comma-separated)">' +
    '            <div class="form-desc">Separate multiple categories with commas.</div>' +
    '          </div>' +
    '          <div class="form-group">' +
    '            <label>Tags</label>' +
    '            <input type="text" id="post-tags" placeholder="e.g. site, sync, sheet (comma-separated)">' +
    '            <div class="form-desc">Separate multiple tags with commas.</div>' +
    '          </div>' +
    '        </div>' +
    '        <!-- Tab 3: Media -->' +
    '        <div class="wp-tab-panel" id="tab-panel-post-media">' +
    '          <div class="form-group">' +
    '            <label>Featured Image URL</label>' +
    '            <input type="text" id="post-image-url" placeholder="https://example.com/images/post-banner.jpg" oninput="previewPostImg()">' +
    '            <div class="form-desc">Image will be attached to this post in Site Media Library.</div>' +
    '            <img id="post-img-preview" class="img-preview" src="" alt="Featured Preview">' +
    '          </div>' +
    '        </div>' +
    '      </div>' +
    '    </div>' +
    '    <div class="wp-footer">' +
    '      <div class="wp-footer-msg" id="wp-post-footer-msg"></div>' +
    '      <div class="wp-footer-actions">' +
    '        <button type="button" class="btn-cancel" onclick="google.script.host.close()">Cancel</button>' +
    '        <button type="button" class="btn-create-wp" id="btn-submit-post" onclick="revsheet_submit_post()">' +
    '          <span>🚀</span> Create Post in Site' +
    '        </button>' +
    '      </div>' +
    '    </div>' +
    '  </div>' +
    '  <!-- Success View -->' +
    '  <div class="success-view" id="wp-post-success-wrap">' +
    '    <div class="success-icon">✓</div>' +
    '    <div class="success-title">Post Created Successfully!</div>' +
    '    <div class="success-desc">The post has been published/saved in Site and appended to your Google Sheet.</div>' +
    '    <div class="success-card">' +
    '      <div class="success-card-row">' +
    '        <span style="color:#64748b;">Post ID:</span>' +
    '        <span style="font-weight:700;" id="succ-post-id">#0</span>' +
    '      </div>' +
    '      <div class="success-card-row">' +
    '        <span style="color:#64748b;">Title:</span>' +
    '        <span style="font-weight:700;" id="succ-post-title">-</span>' +
    '      </div>' +
    '      <div class="success-card-row">' +
    '        <span style="color:#64748b;">Status:</span>' +
    '        <span style="font-weight:700; text-transform:capitalize;" id="succ-post-status">publish</span>' +
    '      </div>' +
    '      <div class="success-card-row">' +
    '        <span style="color:#64748b;">Google Sheet:</span>' +
    '        <span style="font-weight:700; color:#16a34a;">Row Appended ✓</span>' +
    '      </div>' +
    '    </div>' +
    '    <div class="success-actions">' +
    '      <a id="succ-post-link" href="#" target="_blank" class="btn-create-wp" style="text-decoration:none; padding:8px 16px;">' +
    '        <span>🔗</span> View Post' +
    '      </a>' +
    '      <button type="button" class="btn-cancel" onclick="revsheet_reset_post_form()" style="padding:8px 16px;">' +
    '        <span>➕</span> Create Another' +
    '      </button>' +
    '      <button type="button" class="btn-cancel" onclick="google.script.host.close()" style="padding:8px 16px;">Close</button>' +
    '    </div>' +
    '  </div>' +
    '  <script>' +
    '    function switchPostTab(tabId, btn) {' +
    '      document.querySelectorAll(".wp-tab-btn").forEach(b => b.classList.remove("active"));' +
    '      document.querySelectorAll(".wp-tab-panel").forEach(p => p.classList.remove("active"));' +
    '      btn.classList.add("active");' +
    '      const panel = document.getElementById("tab-panel-post-" + tabId);' +
    '      if (panel) panel.classList.add("active");' +
    '    }' +
    '    function previewPostImg() {' +
    '      const url = document.getElementById("post-image-url").value.trim();' +
    '      const preview = document.getElementById("post-img-preview");' +
    '      if (url && (url.startsWith("http://") || url.startsWith("https://"))) {' +
    '        preview.src = url;' +
    '        preview.style.display = "block";' +
    '      } else {' +
    '        preview.style.display = "none";' +
    '      }' +
    '    }' +
    '    function revsheet_submit_post() {' +
    '      const title = document.getElementById("post-title").value.trim();' +
    '      const msg = document.getElementById("wp-post-footer-msg");' +
    '      const btn = document.getElementById("btn-submit-post");' +
    '      if (!title) {' +
    '        msg.innerHTML = \'<span style="color:#dc2626; font-weight:600;">✕ Please enter a post title.</span>\';' +
    '        return;' +
    '      }' +
    '      const payload = {' +
    '        title: title,' +
    '        post_status: document.getElementById("post-status").value,' +
    '        post_type: document.getElementById("post-type").value,' +
    '        content: document.getElementById("post-content").value,' +
    '        excerpt: document.getElementById("post-excerpt").value,' +
    '        slug: document.getElementById("post-slug").value.trim(),' +
    '        categories: document.getElementById("post-categories").value,' +
    '        tags: document.getElementById("post-tags").value,' +
    '        image_url: document.getElementById("post-image-url").value.trim()' +
    '      };' +
    '      btn.disabled = true;' +
    '      btn.innerHTML = \'<span class="spinner"></span> Creating Post...\';' +
    '      msg.innerHTML = \'<span style="color:#64748b;">Submitting post to Site...</span>\';' +
    '      google.script.run' +
    '        .withSuccessHandler(function(res) {' +
    '          btn.disabled = false;' +
    '          btn.innerHTML = \'<span>🚀</span> Create Post in Site\';' +
    '          if (res && res.success) {' +
    '            document.getElementById("wp-post-form-wrap").style.display = "none";' +
    '            document.getElementById("wp-post-success-wrap").style.display = "block";' +
    '            document.getElementById("succ-post-id").innerText = "#" + res.post_id;' +
    '            document.getElementById("succ-post-title").innerText = res.post_title;' +
    '            document.getElementById("succ-post-status").innerText = res.post_status || "publish";' +
    '            if (res.permalink || res.edit_url) {' +
    '              const link = document.getElementById("succ-post-link");' +
    '              link.href = res.permalink || res.edit_url;' +
    '              link.style.display = "inline-flex";' +
    '            }' +
    '          } else {' +
    '            msg.innerHTML = \'<span style="color:#dc2626;">✕ Error: \' + (res ? res.message : "Unknown error") + \'</span>\';' +
    '          }' +
    '        })' +
    '        .withFailureHandler(function(err) {' +
    '          btn.disabled = false;' +
    '          btn.innerHTML = \'<span>🚀</span> Create Post in Site\';' +
    '          msg.innerHTML = \'<span style="color:#dc2626;">✕ Connection error: \' + err.message + \'</span>\';' +
    '        })' +
    '        .revsheet_handle_create_post(payload);' +
    '    }' +
    '    function revsheet_reset_post_form() {' +
    '      document.getElementById("wp-post-success-wrap").style.display = "none";' +
    '      document.getElementById("wp-post-form-wrap").style.display = "flex";' +
    '      document.getElementById("post-title").value = "";' +
    '      document.getElementById("post-content").value = "";' +
    '      document.getElementById("post-excerpt").value = "";' +
    '      document.getElementById("post-slug").value = "";' +
    '      document.getElementById("post-categories").value = "";' +
    '      document.getElementById("post-tags").value = "";' +
    '      document.getElementById("post-image-url").value = "";' +
    '      document.getElementById("post-img-preview").style.display = "none";' +
    '      document.getElementById("wp-post-footer-msg").innerHTML = "";' +
    '    }' +
    '  </script>' +
    '</body>' +
    '</html>';
}

/* [REVSHEET_UX_END:post] */

/* [REVSHEET_UX_START:user] */
// ============================================================================
// 14. DEDICATED Site User Creation UX (MODAL DIALOG & HANDLERS)
// ============================================================================

/**
 * Opens the Site User Creation Dialog inside Google Sheets.
 */
function revsheet_show_create_user_modal() {
  try {
    const html = HtmlService.createHtmlOutput(revsheet_get_create_user_html())
      .setWidth(880)
      .setHeight(650)
      .setTitle("➕ Create User - Site Data Sync");
    SpreadsheetApp.getUi().showModalDialog(html, "Create Site User");
  } catch (e) {
    revsheet_notify("Failed to open Create User modal: " + e.message, "Error");
  }
}

/**
 * Server-side Apps Script handler: Posts user to Site and appends to Sheet.
 *
 * @param {Object} userData User payload collected from modal dialog.
 * @return {Object} Result object.
 */
function revsheet_handle_create_user(userData) {
  try {
    if (!userData || !userData.username) {
      return { success: false, message: "Username is required." };
    }
    if (!userData.email) {
      return { success: false, message: "Email is required." };
    }

    const cleanBase = baseURL.replace(/\/+$/, "");
    const url = cleanBase + "/wp-json/revsheet/v1/action";

    const ss = SpreadsheetApp.getActiveSpreadsheet();
    let targetSheet = null;
    if (syncMode === "user" || syncMode === "users") {
      targetSheet = ss.getSheetByName(sheetTab) || SpreadsheetApp.getActiveSheet();
    } else {
      targetSheet = ss.getSheetByName("Users") || ss.getSheetByName("User") || SpreadsheetApp.getActiveSheet();
    }

    let sheetHeaders = [];
    try {
      if (targetSheet) {
        const lastCol = Math.max(1, targetSheet.getLastColumn());
        const headerRow = targetSheet.getRange(1, 1, 1, lastCol).getValues()[0];
        sheetHeaders = headerRow.map(function (h) { return String(h || "").trim(); });
      }
    } catch (e) { }

    const sheetId = ss ? ss.getId() : "";
    const tabName = targetSheet ? targetSheet.getName() : sheetTab;

    const payload = {
      action: "create_user",
      mode: "user",
      token: accessToken,
      spreadsheet_id: sheetId,
      sheet_tab: tabName,
      headers: sheetHeaders,
      user: userData
    };

    const headers = {
      "Content-Type": "application/json",
      "X-RevSheet-Token": accessToken,
      "Authorization": "Bearer " + accessToken,
      "X-RevSheet-Spreadsheet-Id": sheetId,
      "X-RevSheet-Sheet-Tab": tabName
    };

    const options = {
      method: "POST",
      contentType: "application/json",
      payload: JSON.stringify(payload),
      muteHttpExceptions: true,
      headers: headers
    };

    const response = UrlFetchApp.fetch(url, options);
    const code = response.getResponseCode();
    const content = response.getContentText();

    let resData;
    try {
      resData = JSON.parse(content);
    } catch (parseErr) {
      return { success: false, message: "Invalid server response (HTTP " + code + "): " + content.substring(0, 100) };
    }

    if (code === 200 && resData && resData.success) {
      // Append newly created user row to the active Google Sheet or Users sheet
      try {
        if (targetSheet && resData.data) {
          revsheet_align_and_append_row(targetSheet, resData.data.row_data, resData.data.field_map, "user");
        }
      } catch (sheetErr) {
        Logger.log("Failed to append user row to sheet: " + sheetErr.message);
      }

      return {
        success: true,
        user_id: resData.data ? resData.data.user_id : 0,
        username: resData.data ? resData.data.username : "",
        email: resData.data ? resData.data.email : "",
        role: resData.data ? resData.data.role : "",
        edit_url: resData.data ? resData.data.edit_url : "",
        message: resData.message || "User created successfully!"
      };
    } else {
      const errMsg = (resData && resData.message) ? resData.message : "Error creating user (HTTP " + code + ")";
      return { success: false, message: errMsg };
    }
  } catch (err) {
    return { success: false, message: "Connection error: " + err.message };
  }
}

/**
 * Returns the HTML/CSS/JS template for the Site User Creation UX Modal.
 *
 * @return {string}
 */
function revsheet_get_create_user_html() {
  return '<!DOCTYPE html>' +
    '<html>' +
    '<head>' +
    '  <base target="_top">' +
    '  <style>' +
    '    * { box-sizing: border-box; margin: 0; padding: 0; }' +
    '    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; background: #f0f0f1; color: #2c3338; font-size: 13px; line-height: 1.4; padding: 0; }' +
    '    .wp-wrap { display: flex; flex-direction: column; height: 100vh; }' +
    '    .wp-header { background: #fff; border-bottom: 1px solid #dcdcde; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; }' +
    '    .wp-header h2 { font-size: 16px; font-weight: 700; color: #0B8043; display: flex; align-items: center; gap: 8px; }' +
    '    .wp-badge { background: #0B8043; color: #fff; font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 10px; text-transform: uppercase; }' +
    '    .wp-top-bar { background: #fff; border-bottom: 1px solid #c3c4c7; padding: 12px 20px; display: flex; gap: 14px; align-items: center; flex-wrap: wrap; }' +
    '    .wp-top-field { display: flex; flex-direction: column; gap: 3px; }' +
    '    .wp-top-field label { font-size: 11px; font-weight: 600; color: #646970; text-transform: uppercase; }' +
    '    .wp-top-field input, .wp-top-field select { padding: 8px 10px; border: 1px solid #8c8f94; border-radius: 4px; font-size: 13px; background: #fff; }' +
    '    .wp-top-field input:focus, .wp-top-field select:focus { border-color: #0B8043; }' +
    '    .wp-body { display: flex; flex: 1; overflow: hidden; background: #fff; }' +
    '    .wp-tabs-nav { width: 180px; background: #fafafa; border-right: 1px solid #dcdcde; display: flex; flex-direction: column; overflow-y: auto; }' +
    '    .wp-tab-btn { display: flex; align-items: center; gap: 8px; padding: 11px 14px; border: none; background: transparent; text-align: left; font-size: 12.5px; font-weight: 500; color: #50575e; cursor: pointer; border-bottom: 1px solid #f0f0f1; border-left: 3px solid transparent; transition: all 0.15s; }' +
    '    .wp-tab-btn:hover { background: #f6f7f7; color: #1d2327; }' +
    '    .wp-tab-btn.active { background: #fff; color: #0B8043; font-weight: 700; border-left-color: #0B8043; }' +
    '    .wp-tab-content-area { flex: 1; padding: 18px 22px; overflow-y: auto; background: #fff; }' +
    '    .wp-tab-panel { display: none; }' +
    '    .wp-tab-panel.active { display: block; }' +
    '    .form-group { margin-bottom: 14px; }' +
    '    .form-row-2 { display: flex; gap: 14px; }' +
    '    .form-row-2 .form-group { flex: 1; }' +
    '    label { display: block; font-weight: 600; font-size: 12px; margin-bottom: 4px; color: #1d2327; }' +
    '    .form-desc { font-size: 11px; color: #646970; margin-top: 3px; }' +
    '    input[type="text"], input[type="email"], input[type="password"], select, textarea { width: 100%; padding: 7px 10px; border: 1px solid #8c8f94; border-radius: 4px; font-size: 13px; outline: none; background: #fff; }' +
    '    input:focus, select:focus, textarea:focus { border-color: #0B8043; box-shadow: 0 0 0 1px #0B8043; }' +
    '    textarea { resize: vertical; min-height: 70px; }' +
    '    .btn-secondary { background: #f0f0f1; border: 1px solid #8c8f94; color: #2c3338; padding: 6px 11px; border-radius: 4px; font-size: 12px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; }' +
    '    .btn-secondary:hover { background: #e0e0e0; }' +
    '    .wp-footer { background: #fff; border-top: 1px solid #dcdcde; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; }' +
    '    .wp-footer-msg { font-size: 12.5px; color: #64748b; font-weight: 500; display: flex; align-items: center; gap: 8px; }' +
    '    .wp-footer-actions { display: flex; gap: 10px; align-items: center; }' +
    '    .btn-cancel { background: transparent; border: 1px solid #c3c4c7; color: #50575e; padding: 8px 15px; border-radius: 4px; font-size: 12.5px; font-weight: 600; cursor: pointer; }' +
    '    .btn-cancel:hover { background: #f6f7f7; color: #1d2327; }' +
    '    .btn-create-user { background: #0B8043; border: none; color: #fff; padding: 8px 18px; border-radius: 4px; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }' +
    '    .btn-create-user:hover { background: #0c436c; }' +
    '    .btn-create-user:disabled { background: #cbd5e1; cursor: not-allowed; }' +
    '    .spinner { display: inline-block; width: 14px; height: 14px; border: 2px solid rgba(255,255,255,0.3); border-radius: 50%; border-top-color: #fff; animation: spin 0.8s linear infinite; }' +
    '    @keyframes spin { to { transform: rotate(360deg); } }' +
    '    .success-view { display: none; text-align: center; padding: 40px 20px; }' +
    '    .success-icon { width: 54px; height: 54px; background: #22c55e; color: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; margin: 0 auto 14px; }' +
    '    .success-title { font-size: 18px; font-weight: 700; color: #1e293b; margin-bottom: 6px; }' +
    '    .success-desc { font-size: 13px; color: #64748b; margin-bottom: 20px; line-height: 1.5; }' +
    '    .success-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; max-width: 440px; margin: 0 auto 20px; padding: 14px 18px; text-align: left; }' +
    '    .success-card-row { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #f1f5f9; font-size: 12.5px; }' +
    '    .success-card-row:last-child { border-bottom: none; }' +
    '    .success-actions { display: flex; justify-content: center; gap: 10px; }' +
    '  </style>' +
    '</head>' +
    '<body>' +
    '  <div class="wp-wrap" id="wp-user-form-wrap">' +
    '    <div class="wp-header">' +
    '      <h2><span>👥</span> Site User Creator <span class="wp-badge">Sheet Sync</span></h2>' +
    '      <span style="font-size:12px; color:#646970;">Creates user in Site &amp; appends to Sheet</span>' +
    '    </div>' +
    '    <div class="wp-top-bar">' +
    '      <div class="wp-top-field" style="flex:1;">' +
    '        <label>Username *</label>' +
    '        <input type="text" id="u-username" placeholder="john_doe" required>' +
    '      </div>' +
    '      <div class="wp-top-field" style="flex:1;">' +
    '        <label>Email *</label>' +
    '        <input type="email" id="u-email" placeholder="john@example.com" required>' +
    '      </div>' +
    '      <div class="wp-top-field">' +
    '        <label>Role</label>' +
    '        <select id="u-role">' +
    '          <option value="customer" selected>Customer</option>' +
    '          <option value="subscriber">Subscriber</option>' +
    '          <option value="contributor">Contributor</option>' +
    '          <option value="author">Author</option>' +
    '          <option value="editor">Editor</option>' +
    '          <option value="administrator">Administrator</option>' +
    '        </select>' +
    '      </div>' +
    '    </div>' +
    '    <div class="wp-body">' +
    '      <div class="wp-tabs-nav">' +
    '        <button type="button" class="wp-tab-btn active" onclick="switchUserTab(\'profile\', this)">' +
    '          <span>👤</span> Name &amp; Profile' +
    '        </button>' +
    '        <button type="button" class="wp-tab-btn" onclick="switchUserTab(\'security\', this)">' +
    '          <span>🔐</span> Password' +
    '        </button>' +
    '        <button type="button" class="wp-tab-btn" onclick="switchUserTab(\'extra\', this)">' +
    '          <span>ℹ️</span> Additional Info' +
    '        </button>' +
    '      </div>' +
    '      <div class="wp-tab-content-area">' +
    '        <!-- Tab 1: Profile -->' +
    '        <div class="wp-tab-panel active" id="tab-panel-user-profile">' +
    '          <div class="form-row-2">' +
    '            <div class="form-group">' +
    '              <label>First Name</label>' +
    '              <input type="text" id="u-first-name" placeholder="John">' +
    '            </div>' +
    '            <div class="form-group">' +
    '              <label>Last Name</label>' +
    '              <input type="text" id="u-last-name" placeholder="Doe">' +
    '            </div>' +
    '          </div>' +
    '          <div class="form-group">' +
    '            <label>Display Name Publicly As</label>' +
    '            <input type="text" id="u-display-name" placeholder="John Doe">' +
    '            <div class="form-desc">Defaults to First Name + Last Name or Username if left blank.</div>' +
    '          </div>' +
    '        </div>' +
    '        <!-- Tab 2: Security -->' +
    '        <div class="wp-tab-panel" id="tab-panel-user-security">' +
    '          <div class="form-group">' +
    '            <label>Password</label>' +
    '            <div style="display:flex; gap:8px;">' +
    '              <input type="text" id="u-password" placeholder="Enter password or generate">' +
    '              <button type="button" class="btn-secondary" onclick="generateUserPass()">' +
    '                <span>🎲</span> Generate' +
    '              </button>' +
    '            </div>' +
    '            <div class="form-desc">If left blank, Site will automatically generate a secure 12-character password.</div>' +
    '          </div>' +
    '        </div>' +
    '        <!-- Tab 3: Extra -->' +
    '        <div class="wp-tab-panel" id="tab-panel-user-extra">' +
    '          <div class="form-group">' +
    '            <label>Website URL</label>' +
    '            <input type="text" id="u-website" placeholder="https://example.com">' +
    '          </div>' +
    '          <div class="form-group">' +
    '            <label>Biographical Info</label>' +
    '            <textarea id="u-bio" placeholder="Short biography about this user..."></textarea>' +
    '          </div>' +
    '        </div>' +
    '      </div>' +
    '    </div>' +
    '    <div class="wp-footer">' +
    '      <div class="wp-footer-msg" id="wp-user-footer-msg"></div>' +
    '      <div class="wp-footer-actions">' +
    '        <button type="button" class="btn-cancel" onclick="google.script.host.close()">Cancel</button>' +
    '        <button type="button" class="btn-create-user" id="btn-submit-user" onclick="revsheet_submit_user()">' +
    '          <span>🚀</span> Create User in Site' +
    '        </button>' +
    '      </div>' +
    '    </div>' +
    '  </div>' +
    '  <!-- Success View -->' +
    '  <div class="success-view" id="wp-user-success-wrap">' +
    '    <div class="success-icon">✓</div>' +
    '    <div class="success-title">User Created Successfully!</div>' +
    '    <div class="success-desc">The user has been registered in Site and added to your Google Sheet.</div>' +
    '    <div class="success-card">' +
    '      <div class="success-card-row">' +
    '        <span style="color:#64748b;">User ID:</span>' +
    '        <span style="font-weight:700;" id="succ-user-id">#0</span>' +
    '      </div>' +
    '      <div class="success-card-row">' +
    '        <span style="color:#64748b;">Username:</span>' +
    '        <span style="font-weight:700;" id="succ-user-login">-</span>' +
    '      </div>' +
    '      <div class="success-card-row">' +
    '        <span style="color:#64748b;">Email:</span>' +
    '        <span style="font-weight:700;" id="succ-user-email">-</span>' +
    '      </div>' +
    '      <div class="success-card-row">' +
    '        <span style="color:#64748b;">Role:</span>' +
    '        <span style="font-weight:700; text-transform:capitalize;" id="succ-user-role">customer</span>' +
    '      </div>' +
    '      <div class="success-card-row">' +
    '        <span style="color:#64748b;">Google Sheet:</span>' +
    '        <span style="font-weight:700; color:#16a34a;">Row Appended ✓</span>' +
    '      </div>' +
    '    </div>' +
    '    <div class="success-actions">' +
    '      <a id="succ-user-link" href="#" target="_blank" class="btn-create-user" style="text-decoration:none; padding:8px 16px;">' +
    '        <span>🔗</span> Edit User Profile' +
    '      </a>' +
    '      <button type="button" class="btn-cancel" onclick="revsheet_reset_user_form()" style="padding:8px 16px;">' +
    '        <span>➕</span> Create Another User' +
    '      </button>' +
    '      <button type="button" class="btn-cancel" onclick="google.script.host.close()" style="padding:8px 16px;">Close</button>' +
    '    </div>' +
    '  </div>' +
    '  <script>' +
    '    function switchUserTab(tabId, btn) {' +
    '      document.querySelectorAll(".wp-tab-btn").forEach(b => b.classList.remove("active"));' +
    '      document.querySelectorAll(".wp-tab-panel").forEach(p => p.classList.remove("active"));' +
    '      btn.classList.add("active");' +
    '      const panel = document.getElementById("tab-panel-user-" + tabId);' +
    '      if (panel) panel.classList.add("active");' +
    '    }' +
    '    function generateUserPass() {' +
    '      const chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()";' +
    '      let pass = "";' +
    '      for (let i = 0; i < 14; i++) {' +
    '        pass += chars.charAt(Math.floor(Math.random() * chars.length));' +
    '      }' +
    '      document.getElementById("u-password").value = pass;' +
    '    }' +
    '    function revsheet_submit_user() {' +
    '      const username = document.getElementById("u-username").value.trim();' +
    '      const email = document.getElementById("u-email").value.trim();' +
    '      const msg = document.getElementById("wp-user-footer-msg");' +
    '      const btn = document.getElementById("btn-submit-user");' +
    '      if (!username) {' +
    '        msg.innerHTML = \'<span style="color:#dc2626; font-weight:600;">✕ Please enter a username.</span>\';' +
    '        return;' +
    '      }' +
    '      if (!email || email.indexOf("@") === -1) {' +
    '        msg.innerHTML = \'<span style="color:#dc2626; font-weight:600;">✕ Please enter a valid email.</span>\';' +
    '        return;' +
    '      }' +
    '      const payload = {' +
    '        username: username,' +
    '        email: email,' +
    '        role: document.getElementById("u-role").value,' +
    '        first_name: document.getElementById("u-first-name").value.trim(),' +
    '        last_name: document.getElementById("u-last-name").value.trim(),' +
    '        display_name: document.getElementById("u-display-name").value.trim(),' +
    '        password: document.getElementById("u-password").value,' +
    '        website: document.getElementById("u-website").value.trim(),' +
    '        description: document.getElementById("u-bio").value.trim()' +
    '      };' +
    '      btn.disabled = true;' +
    '      btn.innerHTML = \'<span class="spinner"></span> Creating User...\';' +
    '      msg.innerHTML = \'<span style="color:#64748b;">Registering user in Site...</span>\';' +
    '      google.script.run' +
    '        .withSuccessHandler(function(res) {' +
    '          btn.disabled = false;' +
    '          btn.innerHTML = \'<span>🚀</span> Create User in Site\';' +
    '          if (res && res.success) {' +
    '            document.getElementById("wp-user-form-wrap").style.display = "none";' +
    '            document.getElementById("wp-user-success-wrap").style.display = "block";' +
    '            document.getElementById("succ-user-id").innerText = "#" + res.user_id;' +
    '            document.getElementById("succ-user-login").innerText = res.username;' +
    '            document.getElementById("succ-user-email").innerText = res.email;' +
    '            document.getElementById("succ-user-role").innerText = res.role || "customer";' +
    '            if (res.edit_url) {' +
    '              const link = document.getElementById("succ-user-link");' +
    '              link.href = res.edit_url;' +
    '              link.style.display = "inline-flex";' +
    '            }' +
    '          } else {' +
    '            msg.innerHTML = \'<span style="color:#dc2626;">✕ Error: \' + (res ? res.message : "Unknown error") + \'</span>\';' +
    '          }' +
    '        })' +
    '        .withFailureHandler(function(err) {' +
    '          btn.disabled = false;' +
    '          btn.innerHTML = \'<span>🚀</span> Create User in Site\';' +
    '          msg.innerHTML = \'<span style="color:#dc2626;">✕ Connection error: \' + err.message + \'</span>\';' +
    '        })' +
    '        .revsheet_handle_create_user(payload);' +
    '    }' +
    '    function revsheet_reset_user_form() {' +
    '      document.getElementById("wp-user-success-wrap").style.display = "none";' +
    '      document.getElementById("wp-user-form-wrap").style.display = "flex";' +
    '      document.getElementById("u-username").value = "";' +
    '      document.getElementById("u-email").value = "";' +
    '      document.getElementById("u-first-name").value = "";' +
    '      document.getElementById("u-last-name").value = "";' +
    '      document.getElementById("u-display-name").value = "";' +
    '      document.getElementById("u-password").value = "";' +
    '      document.getElementById("u-website").value = "";' +
    '      document.getElementById("u-bio").value = "";' +
    '      document.getElementById("wp-user-footer-msg").innerHTML = "";' +
    '    }' +
    '  </script>' +
    '</body>' +
    '</html>';
}

/* [REVSHEET_UX_END:user] */
