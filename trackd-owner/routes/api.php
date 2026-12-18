<?php

use App\Http\Controllers\API\AppSettingsController;
use App\Http\Controllers\API\UserFirebaseController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\CancellationReasonController;
use App\Http\Controllers\API\AccountManagementController;
use App\Http\Controllers\API\TagController;
use App\Http\Controllers\API\CategoryController;
use App\Http\Controllers\API\BannerController;
use App\Http\Controllers\API\FavouriteController;
use App\Http\Controllers\API\ProductController;
use App\Http\Controllers\API\ServiceController;
use App\Http\Controllers\API\VendorController;
use App\Http\Controllers\API\PartnerController;
use App\Http\Controllers\API\VendorTypeController;
use App\Http\Controllers\API\CouponController;
use App\Http\Controllers\API\SearchDataController;
use App\Http\Controllers\API\SearchController;
use App\Http\Controllers\API\DeliveryAddressController;
use App\Http\Controllers\API\PaymentMethodController;
use App\Http\Controllers\API\OrderController;
use App\Http\Controllers\API\TrackOrderController;
use App\Http\Controllers\API\PackageOrderController;
use App\Http\Controllers\API\RegularOrderController;
use App\Http\Controllers\API\PackageTypeController;
use App\Http\Controllers\API\ChatNotificationController;
use App\Http\Controllers\API\DriverTypeController;
use App\Http\Controllers\API\RatingController;
use App\Http\Controllers\API\EarningController;
use App\Http\Controllers\API\ExternalRedirectController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\WalletController;
use App\Http\Controllers\API\OrderPaymentCallbackController;
use App\Http\Controllers\API\WebhookPaymentCallbackController;
use App\Http\Controllers\API\OTPController;
use App\Http\Controllers\API\SocialLoginController;
use App\Http\Controllers\API\ReviewController;
use App\Http\Controllers\API\ProductReviewController;
use App\Http\Controllers\API\ProductReviewSummaryController;
use App\Http\Controllers\API\VendorPackageTypePricingController;
use App\Http\Controllers\API\VendorServiceController;
use App\Http\Controllers\API\VehicleTypeController;
use App\Http\Controllers\API\TaxiOrderController;
use App\Http\Controllers\API\TaxiDriverOrderController;
use App\Http\Controllers\API\PaymentAccountController;
use App\Http\Controllers\API\PayoutController;
use App\Http\Controllers\API\WalletTransferController;
use App\Http\Controllers\API\LoyaltyPointController;
use App\Http\Controllers\API\GeocoderController;
use App\Http\Controllers\API\ProductMiscController;
use App\Http\Controllers\API\FlashSaleController;
use App\Http\Controllers\API\OnboardingController;
use App\Http\Controllers\API\FaqController;
use App\Http\Controllers\API\SignedMediaController;
use App\Http\Controllers\API\MyVendorController;
use App\Http\Controllers\API\DocumentRequestController;
use App\Http\Controllers\API\Hlt\AiController as HltAiController;
use App\Http\Controllers\API\Hlt\BusinessController as HltBusinessController;
use App\Http\Controllers\API\Hlt\CallController as HltCallController;
use App\Http\Controllers\API\Hlt\CartController as HltCartController;
use App\Http\Controllers\API\Hlt\ChannelController as HltChannelController;
use App\Http\Controllers\API\Hlt\ChatController as HltChatController;
use App\Http\Controllers\API\Hlt\ContactController as HltContactController;
use App\Http\Controllers\API\Hlt\GroupController as HltGroupController;
use App\Http\Controllers\API\Hlt\StatusController as HltStatusController;
use App\Http\Controllers\API\Movietime\CatalogController as MtCatalogController;
use App\Http\Controllers\API\Movietime\LibraryController as MtLibraryController;
use App\Http\Controllers\API\Movietime\UploadController as MtUploadController;
use App\Http\Controllers\API\MoneyTransfer\RecipientController as MtfRecipientController;
use App\Http\Controllers\API\MoneyTransfer\SettingsController as MtfSettingsController;
use App\Http\Controllers\API\MoneyTransfer\TransferController as MtfTransferController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/
//CRON Job
Route::get('/cron/job', function (Request $request) {
    //
    $appKey  = env("CRON_JOB_KEY", "");
    $urlAppKey = str_ireplace(" ", "+", $request->key);
    //
    if ($appKey != $urlAppKey) {
        return response()->json([
            "message" => "Unauthorized",
        ], 401);
    }

    $artisan = \Artisan::call("schedule:run");
    $output = \Artisan::output();
    return response()->json([
        "message" => "schedule runed",
        "output" => $output
    ]);
})->name('cron.job');

//App settings
Route::get('/app/settings', [AppSettingsController::class, 'index']);
Route::get('/app/onboarding', [OnboardingController::class, 'index']);
Route::get('/app/faqs', [FaqController::class, 'index']);
Route::get('/cancellation/reasons', [CancellationReasonController::class, 'index']);

// Auth
Route::group(['middleware' => ['rate.limit.otp']], function () {
    //otps
    Route::post('otp/send', [OTPController::class, 'sendOTP'])->name('otp.send');
    Route::post('otp/verify', [OTPController::class, 'verifyOTP'])->name('otp.verify');
    Route::post('otp/firebase/verify', [OTPController::class, 'verifyFirebaseToken'])->name('otp.firebase.verify');
});

Route::post('login', [AuthController::class, 'login']);
Route::post('vendor/register', [PartnerController::class, 'vendor']);
Route::post('driver/register', [PartnerController::class, 'driver']);
Route::post('login/qrcode', [AuthController::class, 'qrlogin']);
Route::post('social/login', [SocialLoginController::class, 'login']);
Route::post('register', [AuthController::class, 'register']);

Route::get('verify/phone', [AuthController::class, 'verifyPhoneAccount']);
Route::post('password/reset/init', [AuthController::class, 'passwordReset']);
// Route::get('password/update/{code}/{email}', PasswordResetLivewire::class)->name('password.reset.link');

Route::get('tags', [TagController::class, "index"]);
Route::get('categories', [CategoryController::class, "index"]);
Route::get('banners', [BannerController::class, "index"]);
Route::apiResource('products', ProductController::class);
Route::get('product/review/summary', [ProductReviewSummaryController::class, 'index']);
Route::get('product/frequent', [ProductMiscController::class, 'frequent']);
Route::apiResource('services', ServiceController::class);
Route::get('service/durations', [ServiceController::class, 'durations']);
Route::apiResource('vendors', VendorController::class);
Route::get('vendor/reviews', [ReviewController::class, 'index']);
Route::get('product/reviews', [ProductReviewController::class, 'index']);
Route::apiResource('vendor/types', VendorTypeController::class);
Route::get('coupons/{code}', [CouponController::class, 'show']);
Route::get('coupons', [CouponController::class, 'index']);
Route::get('coupons/details/{id}', [CouponController::class, 'details']);
Route::get('search', [SearchController::class, 'index']);
Route::get('search/data', [SearchDataController::class, 'index']);
Route::get('flash/sales', [FlashSaleController::class, 'index']);

//package delivery
Route::get('package/types', [PackageTypeController::class, 'index']);
Route::get('partner/vehicle/types', [PartnerController::class, 'vehicleTypes']);
Route::get('partner/car/makes', [PartnerController::class, 'carMakes']);
Route::get('partner/car/models', [PartnerController::class, 'carModels']);
//
Route::post('order/payment/callback', [OrderPaymentCallbackController::class, 'order'])->name('api.payment.callback');
Route::post('wallet/topup/callback', [OrderPaymentCallbackController::class, 'wallet'])->name('api.wallet.topup.callback');
Route::post('subscription/callback', [OrderPaymentCallbackController::class, 'subscription'])->name('api.subscription.callback');
Route::any('external/payment/callback/{hash}', [WebhookPaymentCallbackController::class, 'index'])->name('api.payment.webhook');
Route::post('money-transfer/webhook/{gateway}', [MtfTransferController::class, 'webhook'])->name('api.mtf.webhook');
Route::apiResource('payment/methods', PaymentMethodController::class)->only('index');

//geocoding
Route::get('geocoder/{type}', [GeocoderController::class, 'index']);
Route::get('geocoder/2/reserve', [GeocoderController::class, 'newReverse']);
Route::get('geocoder/place/details', [GeocoderController::class, 'reverseDetails']);
Route::get('/download/digital/files/{id}', [SignedMediaController::class, 'download'])->name('digital.download');
//Server run external apis
Route::apiResource('external/redirect', ExternalRedirectController::class)->only('index');




Route::group(['middleware' => ['auth:sanctum']], function () {

    Route::apiResource('favourites', FavouriteController::class);
    Route::post('device/token/sync', [UserFirebaseController::class, 'syncTokens']);
    Route::get('logout', [AuthController::class, 'logout']);
    Route::get('my/profile', [UserController::class, 'myProfile']);
    Route::put('profile/update', [AuthController::class, 'profileUpdate']);
    Route::put('profile/password/update', [AuthController::class, 'changePassword']);
    Route::delete('account/delete', [AccountManagementController::class, 'delete']);
    Route::apiResource('delivery/addresses', DeliveryAddressController::class);
    Route::apiResource('orders', OrderController::class)->only('index', 'show', 'update');
    Route::middleware('throttle.order.api')->group(function () {
        Route::post('orders', [OrderController::class, 'store']);
    });

    Route::post('/track/order', [TrackOrderController::class, "track"]);
    Route::apiResource('rating', RatingController::class)->only('store');
    Route::post('product/reviews', [ProductReviewController::class, 'store']);
    //package delivery
    Route::post('package/order/vendors', [PackageOrderController::class, 'fetchVendors']);
    Route::get('package/order/summary', [PackageOrderController::class, 'summary']);
    Route::get('general/order/summary', [RegularOrderController::class, 'summary']);
    Route::post('package/order/stop/verify/{id}', [PackageOrderController::class, 'verifyOrderStop']);
    //
    Route::post('chat/notification', [ChatNotificationController::class, 'send']);

    //earning
    Route::get('earning/user', [EarningController::class, 'user']);
    Route::get('earning/vendor', [EarningController::class, 'vendor']);
    Route::get('users', [UserController::class, 'index']);
    Route::get('vendor/{id}/details', [VendorController::class, 'fullDeatils']);

    //wallets
    Route::get('wallet/balance', [WalletController::class, 'index']);
    Route::post('wallet/topup', [WalletController::class, 'topup']);
    Route::get('wallet/transactions', [WalletController::class, 'transactions']);
    Route::post('wallet/transfer', [WalletController::class, 'transferBalance']);

    //taxi booking
    Route::get('vehicle/types', [VehicleTypeController::class, 'index']);
    Route::get('vehicle/types/pricing', [VehicleTypeController::class, 'calculateFee']);
    Route::post('taxi/book/order', [TaxiOrderController::class, 'book']);
    Route::get('taxi/current/order', [TaxiOrderController::class, 'current']);
    Route::get('taxi/order/cancel/{id}', [TaxiOrderController::class, 'cancelOrder']);
    Route::get('taxi/driver/info/{id}', [TaxiOrderController::class, 'driverInfo']);
    Route::get('taxi/location/available', [TaxiOrderController::class, 'location_available']);
    Route::get('taxi/location/history', [TaxiOrderController::class, 'location_history']);
    // driver section
    Route::group(['middleware' => ['role:driver']], function () {
        Route::post('taxi/order/asignment/reject', [TaxiDriverOrderController::class, 'driverRejectAssignment']);
        Route::post('taxi/order/asignment/accept', [TaxiDriverOrderController::class, 'driverAcceptAssignment']);
    });

    //Payments
    Route::apiResource('payment/accounts', PaymentAccountController::class);
    Route::apiResource('payouts/request', PayoutController::class)->only('store');
    //Wallet transfer
    Route::get('wallet/my/address', [WalletTransferController::class, 'walletAddress']);
    Route::get('wallet/address/search', [WalletTransferController::class, 'walletAddressSearch']);
    Route::post('wallet/address/transfer', [WalletTransferController::class, 'walletTransfer']);
    //loyalty point
    Route::get('loyalty/point/my', [LoyaltyPointController::class, 'current']);
    Route::get('loyalty/point/my/report', [LoyaltyPointController::class, 'report']);
    Route::post('loyalty/point/my/withdraw', [LoyaltyPointController::class, 'withdraw']);

    //
    Route::group(['middleware' => ['role:manager']], function () {

        Route::post('availability/vendor/{id}', [VendorController::class, 'toggleVendorAvailablity']);
        Route::apiResource('/vendor/package/pricing', VendorPackageTypePricingController::class);
        //separate the my services into get, post, put, delete
        Route::get('/my/services', [VendorServiceController::class, 'index']);
        Route::post('/my/services', [VendorServiceController::class, 'store']);
        Route::put('/my/services/{id}', [VendorServiceController::class, 'update']);
        Route::delete('/my/services/{id}', [VendorServiceController::class, 'destroy']);

        //
        Route::get('/my/vendors', [MyVendorController::class, 'index']);
        Route::post('/switch/vendor', [MyVendorController::class, 'switchVendor']);

        //document submission
        Route::post('/my/vendor/document/request/submission', [DocumentRequestController::class, 'vendor']);
    });


    //driver
    Route::group(['middleware' => ['role:driver']], function () {
        Route::post('driver/type/switch', [DriverTypeController::class, 'switchType']);
        Route::post('driver/vehicle/register', [DriverTypeController::class, 'registerVehicle']);
        Route::get('driver/vehicles', [DriverTypeController::class, 'vehicles']);
        Route::post('driver/vehicle/{id}/activate', [DriverTypeController::class, 'activateVehicle']);
        // Route::post('driver/order/accept', [DriverTypeController::class, 'activateVehicle']);
        // Route::post('driver/order/reject', [DriverTypeController::class, 'activateVehicle']);
        //document submission
        Route::post('/driver/document/request/submission', [DocumentRequestController::class, 'driver']);
    });

    // Hey Let's Talk (HLT) - WhatsApp Business-style Messaging, Calls, Channels & Commerce
    Route::prefix('hlt')->group(function () {
        // Contacts & Settings
        Route::get('contacts', [HltContactController::class, 'index']);
        Route::get('contacts/blocked', [HltContactController::class, 'blocked']);
        Route::post('contacts/{userId}/block', [HltContactController::class, 'block']);
        Route::delete('contacts/{userId}/unblock', [HltContactController::class, 'unblock']);
        Route::get('settings', [HltContactController::class, 'settings']);
        Route::put('settings', [HltContactController::class, 'updateSettings']);

        // Chats & Live Translation
        Route::get('chats', [HltChatController::class, 'index']);
        Route::post('chats/direct', [HltChatController::class, 'startDirect']);
        Route::get('chats/{conversationId}/messages', [HltChatController::class, 'messages']);
        Route::post('chats/{conversationId}/messages', [HltChatController::class, 'sendMessage']);
        Route::post('chats/{conversationId}/translate', [HltChatController::class, 'toggleTranslation']);
        Route::post('chats/{conversationId}/read', [HltChatController::class, 'markRead']);
        Route::delete('chats/{conversationId}/messages/{messageId}', [HltChatController::class, 'deleteMessage']);
        Route::post('translate', [HltChatController::class, 'translateText']);

        // Status / Stories
        Route::get('statuses', [HltStatusController::class, 'index']);
        Route::post('statuses', [HltStatusController::class, 'store']);
        Route::post('statuses/{statusId}/view', [HltStatusController::class, 'markViewed']);
        Route::delete('statuses/{statusId}', [HltStatusController::class, 'destroy']);

        // Groups
        Route::get('groups', [HltGroupController::class, 'index']);
        Route::post('groups', [HltGroupController::class, 'store']);
        Route::post('groups/join', [HltGroupController::class, 'joinByCode']);
        Route::get('groups/{groupId}', [HltGroupController::class, 'show']);
        Route::put('groups/{groupId}', [HltGroupController::class, 'update']);
        Route::post('groups/{groupId}/members', [HltGroupController::class, 'addMembers']);
        Route::delete('groups/{groupId}/members/{userId}', [HltGroupController::class, 'removeMember']);

        // Channels
        Route::get('channels', [HltChannelController::class, 'index']);
        Route::post('channels', [HltChannelController::class, 'store']);
        Route::get('channels/{channelId}', [HltChannelController::class, 'show']);
        Route::put('channels/{channelId}', [HltChannelController::class, 'update']);
        Route::post('channels/{channelId}/follow', [HltChannelController::class, 'follow']);
        Route::delete('channels/{channelId}/unfollow', [HltChannelController::class, 'unfollow']);
        Route::get('channels/{channelId}/posts', [HltChannelController::class, 'posts']);
        Route::post('channels/{channelId}/posts', [HltChannelController::class, 'createPost']);

        // Business Profile, Catalog & Posts
        Route::get('businesses', [HltBusinessController::class, 'index']);
        Route::get('businesses/{vendorId}', [HltBusinessController::class, 'show']);
        Route::post('businesses/{vendorId}/follow', [HltBusinessController::class, 'follow']);
        Route::delete('businesses/{vendorId}/unfollow', [HltBusinessController::class, 'unfollow']);
        Route::get('businesses/{vendorId}/catalog', [HltBusinessController::class, 'catalog']);
        Route::get('businesses/{vendorId}/reviews', [HltBusinessController::class, 'reviews']);
        Route::get('businesses/{vendorId}/posts', [HltBusinessController::class, 'posts']);
        Route::post('businesses/{vendorId}/posts', [HltBusinessController::class, 'storePost']);

        // Cart & Send Cart to Business Chat
        Route::get('cart', [HltCartController::class, 'show']);
        Route::post('cart/items', [HltCartController::class, 'addItem']);
        Route::patch('cart/items/{itemId}', [HltCartController::class, 'updateItem']);
        Route::delete('cart/items/{itemId}', [HltCartController::class, 'removeItem']);
        Route::post('cart/send', [HltCartController::class, 'sendToBusinessChat']);

        // Calls, Group Video & Recording Consent
        Route::get('calls', [HltCallController::class, 'index']);
        Route::post('calls', [HltCallController::class, 'store']);
        Route::get('calls/{callId}', [HltCallController::class, 'show']);
        Route::post('calls/{callId}/status', [HltCallController::class, 'updateStatus']);
        Route::post('calls/{callId}/recording/request', [HltCallController::class, 'requestRecording']);
        Route::post('calls/{callId}/recording/consent', [HltCallController::class, 'submitRecordingConsent']);
        Route::post('calls/{callId}/recording/stop', [HltCallController::class, 'stopRecording']);
        Route::get('calls/{callId}/ice-config', [HltCallController::class, 'iceConfig']);
        Route::post('calls/{callId}/signal', [HltCallController::class, 'sendSignal']);
        Route::get('calls/{callId}/signals', [HltCallController::class, 'getSignals']);

        // AI (OpenAI: Translation, Voice Transcription, Translated Speech, Realtime Audio)
        Route::post('ai/translate', [HltAiController::class, 'translate']);
        Route::post('ai/transcribe', [HltAiController::class, 'transcribe']);
        Route::post('ai/speech', [HltAiController::class, 'speech']);
        Route::post('ai/realtime-session', [HltAiController::class, 'realtimeSession']);
    });

    // MovieTime - Multi-Services Streaming, TMDB Integration & Manual Movie Uploads
    Route::prefix('movietime')->group(function () {
        Route::get('home', [MtCatalogController::class, 'home']);
        Route::get('categories', [MtCatalogController::class, 'categories']);
        Route::get('titles', [MtCatalogController::class, 'titles']);
        Route::get('search', [MtCatalogController::class, 'search']);
        Route::get('titles/{id}', [MtCatalogController::class, 'show']);
        Route::get('titles/{id}/seasons/{season}', [MtCatalogController::class, 'seasonEpisodes']);

        // TMDB & Internet Archive (archive.org) Movie API Integrations
        Route::get('tmdb/search', [MtCatalogController::class, 'tmdbSearch']);
        Route::post('tmdb/import', [MtCatalogController::class, 'tmdbImport']);
        Route::get('archive/search', [MtCatalogController::class, 'archiveSearch']);
        Route::post('archive/import', [MtCatalogController::class, 'archiveImport']);

        // Manual Movie / Series / Episode Uploads
        Route::post('upload', [MtUploadController::class, 'uploadTitle']);
        Route::post('titles/{titleId}/episodes', [MtUploadController::class, 'uploadEpisode']);
        Route::put('titles/{id}', [MtUploadController::class, 'updateTitle']);
        Route::delete('titles/{id}', [MtUploadController::class, 'deleteTitle']);

        // Watchlist, Watch History & Notifications
        Route::get('watchlist', [MtLibraryController::class, 'watchlist']);
        Route::post('watchlist/{titleId}', [MtLibraryController::class, 'addToWatchlist']);
        Route::delete('watchlist/{titleId}', [MtLibraryController::class, 'removeFromWatchlist']);
        Route::delete('watchlist', [MtLibraryController::class, 'clearWatchlist']);

        Route::get('history', [MtLibraryController::class, 'history']);
        Route::put('history/{titleId}/progress', [MtLibraryController::class, 'updateProgress']);
        Route::delete('history/{titleId}', [MtLibraryController::class, 'deleteHistoryItem']);
        Route::delete('history', [MtLibraryController::class, 'clearHistory']);

        Route::get('notifications', [MtLibraryController::class, 'notifications']);
        Route::patch('notifications/{id}/read', [MtLibraryController::class, 'markNotificationRead']);
        Route::delete('notifications', [MtLibraryController::class, 'clearNotifications']);
    });

    // Money Transfer - Recipients, FX Rates, Fee Calculator, Flutterwave & Alternative Gateways
    Route::prefix('money-transfer')->group(function () {
        Route::get('countries-banks', [MtfRecipientController::class, 'countriesAndBanks']);
        Route::get('recipients', [MtfRecipientController::class, 'index']);
        Route::post('recipients', [MtfRecipientController::class, 'store']);
        Route::put('recipients/{id}', [MtfRecipientController::class, 'update']);
        Route::delete('recipients/{id}', [MtfRecipientController::class, 'destroy']);

        Route::post('calculate-fee', [MtfTransferController::class, 'calculateFee']);
        Route::get('fees-limits', [MtfTransferController::class, 'feesAndLimits']);
        Route::get('exchange-rates', [MtfTransferController::class, 'exchangeRates']);
        Route::post('pin/set', [MtfTransferController::class, 'setPin']);
        Route::post('pin/verify', [MtfTransferController::class, 'verifyPin']);

        Route::get('transfers', [MtfTransferController::class, 'history']);
        Route::post('transfers', [MtfTransferController::class, 'initiate']);
        Route::get('transfers/{idOrRef}', [MtfTransferController::class, 'show']);
        Route::get('track/{reference}', [MtfTransferController::class, 'track']);

        Route::get('notifications/settings', [MtfSettingsController::class, 'getNotifications']);
        Route::put('notifications/settings', [MtfSettingsController::class, 'updateNotifications']);
    });
});
