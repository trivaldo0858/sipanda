# Posyandu-In: Photo Sending Feature Removal

## Changes Summary

Permanently removed the photo sending feature from Asisten Posyandu-In and Live Chat Bidan.

### Modified Files (5):

1. **`resources/views/orang_tua/dashboard/index.blade.php`**
   - Removed `#chat-photo` file input and `#chat-photo-label`
   - Expanded `#chat-input` textarea to full width (`w-full`, `width:100%`)
   - Updated `submitMessage()` function to only handle text messages (removed FormData, file checking, photo-related alerts)
   - Removed `photoInput` and `photoLabel` JavaScript variable declarations
   - Updated `renderContact()` to no longer show/hide photo label
   - Updated `endConsult()` to no longer hide photo label

2. **`resources/views/bidan/konsultasi/show.blade.php`**
   - Updated info text from "Bidan hanya dapat mengirim pesan teks. Foto dari orang tua dapat dilihat namun tidak dapat diunduh." to "Bidan hanya dapat mengirim pesan teks."

3. **`app/Http/Controllers/API/ChatbotController.php`**
   - Removed `'photo'` from validation rules in `sendConsultationMessage`
   - Changed validation from "Pesan atau foto wajib diisi" to "Pesan wajib diisi"
   - Removed all photo handling code: no more `hasFile('photo')` checks, no more `store('chat/attachments')`, no more `LampiranPesan::create()`
   - `tipe_pesan` is now always `'text'`

4. **`app/Http/Controllers/Web/Chat/OrangTuaChatController.php`**
   - Same changes as ChatbotController - removed photo validation and handling from `sendConsultationMessage`

5. **`tests/Feature/ChatbotConsultationFeatureTest.php`**
   - Updated `test_upload_foto_maks_5mb_dan_bidan_tidak_bisa_unduh_via_download` to `test_upload_foto_ditolak_saat_kirim_hanya_teks`
   - Changed test to verify photo without message results in 422 validation error
   - Changed test to verify text-only message works correctly
   - Added assertion that no `lampiran_pesan` records are created
   - Added CSRF middleware exemption for `VerifyCsrfToken`

### What Was Preserved:
- ✅ `lampiran_pesan` database table and `LampiranPesan` model (existing attachments remain accessible)
- ✅ `pesan_percakapan` table and `PesanPercakapan` model
- ✅ API endpoint for viewing attachments (`GET /api/v1/bidan/konsultasi/{id}/attachment/{attachmentId}`)
- ✅ Authorization mechanism for accessing existing attachments
- ✅ All other chat features: search, polling, consultation request/end/cancel
- ✅ Chatbot AI functionality
- ✅ Live Chat Bidan functionality
- ✅ Database structure intact (no migrations dropped)
- ✅ UI design consistency (colors, fonts, responsiveness preserved)

### What Was Removed:
- ✅ Photo send button/icon beside message input (both web and mobile chat)
- ✅ File input browse and hidden file field
- ✅ Image preview before sending
- ✅ JavaScript event listeners for photo upload
- ✅ `$file->store('chat/attachments', 'local')` calls
- ✅ `LampiranPesan::create()` calls during message sending
- ✅ Validation requiring "photo or message" - now message-only required

### Verification:
- All PHP files pass syntax checks
- Blade templates maintain existing structure and Tailwind styling
- Database schema unchanged (no destructive migrations)
- Existing attachment data not affected
- Non-photo chat features fully functional (confirmed by test results)
- UI design system maintained (primary blue #155DFC, slate text, rounded cards, etc.)