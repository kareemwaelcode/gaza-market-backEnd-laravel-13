

<?php $__env->startSection('title', 'Profile'); ?>

<?php $__env->startSection('content'); ?>
<div class="profile-page-layout">
  <div class="row g-3 align-items-start">

    <div class="col-12 col-lg-2 sidebar-col sidebar-col--left order-2 order-lg-1">
      <div class="surface mb-card">
        <div class="surface__title">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="6"/></svg>
          <span data-i18n="sidebar.menu">Menu</span>
        </div>

        <nav class="sidebar-nav" aria-label="Sidebar navigation">
          <a href="profile" class="sidebar-nav__link sidebar-nav__link--profile is-current active" aria-current="page">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user-round-pen-icon lucide-user-round-pen Profile-edit"><path d="M2 21a8 8 0 0 1 10.821-7.487"/><path d="M21.378 16.626a1 1 0 0 0-3.004-3.004l-4.01 4.012a2 2 0 0 0-.506.854l-.837 2.87a.5.5 0 0 0 .62.62l2.87-.837a2 2 0 0 0 .854-.506z"/><circle cx="10" cy="8" r="5"/></svg>           
          <span data-i18n="sidebar.profile">Profile</span>
          </a>
          <a href="<?php echo e(route('gazamarket.home')); ?>" class="sidebar-nav__link sidebar-nav__link--home">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8.62 13.8A2.25 2.25 0 1 1 12 10.836a2.25 2.25 0 1 1 3.38 2.966l-2.626 2.856a.998.998 0 0 1-1.507 0z"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
            <span data-i18n="sidebar.home">Home</span>
          </a>
          <a href="<?php echo e(route('gazamarket.places')); ?>" class="sidebar-nav__link sidebar-nav__link--places" aria-disabled="true">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 21v-5a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v5"/><path d="M17.774 10.31a1.12 1.12 0 0 0-1.549 0 2.5 2.5 0 0 1-3.451 0 1.12 1.12 0 0 0-1.548 0 2.5 2.5 0 0 1-3.452 0 1.12 1.12 0 0 0-1.549 0 2.5 2.5 0 0 1-3.77-3.248l2.889-4.184A2 2 0 0 1 7 2h10a2 2 0 0 1 1.653.873l2.895 4.192a2.5 2.5 0 0 1-3.774 3.244"/><path d="M4 10.95V19a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8.05"/></svg>
            <span data-i18n="sidebar.places">Places</span>
          </a>
          <a href="market.html" class="sidebar-nav__link sidebar-nav__link--market" aria-disabled="true">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
            <span data-i18n="sidebar.market">Market</span>
          </a>
          <a href="#" class="sidebar-nav__link sidebar-nav__link--messages" aria-disabled="true">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-bike-icon lucide-bike"><circle cx="18.5" cy="17.5" r="3.5"/><circle cx="5.5" cy="17.5" r="3.5"/><circle cx="15" cy="5" r="1"/><path d="M12 17.5V14l-3-3 4-3 2 3h2"/></svg>       
              <span data-i18n="bottomNav.delivery">Delivery</span>
            <span class="sidebar-nav__badge" aria-label="Delivery service, coming soon" data-i18n="sidebar.soon">soon</span>
          </a>
        </nav>
      </div>

       <div class="help-card mb-card">
        <div class="help-card__title">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
            fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" class="help-users" aria-hidden="true">
            <path d="M18 21a8 8 0 0 0-16 0"/>
            <circle cx="10" cy="8" r="5"/>
            <path d="M22 20c0-3.37-2-6.5-4-8a5 5 0 0 0-.45-8.3"/>
          </svg>
        </div>
                  <span data-i18n="help.title">How Can You Help?</span>

        <p class="help-card__desc" data-i18n="help.desc">
          Help update local market prices! Add the prices you find to help others know the cost of basic food staples in the area.
        </p>
        <a class="btn btn-primary help-user" href="<?php echo e(route('gazamarket.guide')); ?>" data-i18n="help.guideLink">Your guide to adding a new price</a>
      </div>
    </div>

    <div class="col-12 col-lg-10 order-1 order-lg-2">
      <div class="profile-card">
        <div class="profile-card__head">
          <h2 data-i18n="profile.title">Profile</h2>
          <button class="btn-edit" id="editProfileBtn" type="button">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user-pen-icon lucide-user-pen"><path d="M11.5 15H7a4 4 0 0 0-4 4v2"/><path d="M21.378 16.626a1 1 0 0 0-3.004-3.004l-4.01 4.012a2 2 0 0 0-.506.854l-.837 2.87a.5.5 0 0 0 .62.62l2.87-.837a2 2 0 0 0 .854-.506z"/><circle cx="10" cy="7" r="4"/></svg>
            <span data-i18n="profile.editBtn">Edit Profile</span>
          </button>
        </div>

        <hr class="pf-hr">

        <div class="profile-card__body">
          <div class="pf-identity">
            <div class="avatar-wrap" id="avatarWrap">
              <div class="avatar" id="avatar"></div>
              <div class="avatar-edit-btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13.997 4a2 2 0 0 1 1.76 1.05l.486.9A2 2 0 0 0 18.003 7H20a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h1.997a2 2 0 0 0 1.759-1.048l.489-.904A2 2 0 0 1 10.004 4z"/><circle cx="12" cy="13" r="3"/></svg>
              </div>
            </div>
            <div class="upload-status" id="uploadStatus"></div>
            <h1 class="user-name" id="userName"></h1>
            <div class="user-phone">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="phone-coll"><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"/></svg>
              <span id="userPhone"></span>
            </div>
          </div>

          <div class="pf-details">
            <div class="pf-stats-grid">
              <div class="stat-tile">
                <div class="stat-tile__icon">
                  <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-map-pin-icon lucide-map-pin"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg>
                </div>
                <div>
                  <div class="stat-tile__value" id="userRegion" data-value="">—</div>
                  <div class="stat-tile__label" data-i18n="stats.region">Region</div>
                </div>
              </div>

              <div class="stat-tile">
                <div class="stat-tile__icon stat-tile__icon--points">
                  <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-star-plus-icon lucide-star-plus"><path d="M11.013 18.582 6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.12 2.12 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.12 2.12 0 0 0 1.597-1.16l2.309-4.679a.53.53 0 0 1 .95 0l2.31 4.679a2.12 2.12 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904L20 11.5"/><path d="M15 18h6"/><path d="M18 15v6"/></svg>
                </div>
                <div>
                  <div class="stat-tile__value" id="userPoints">0</div>
                  <div class="stat-tile__label" data-i18n="stats.points">Points</div>
                </div>
              </div>

              <div class="stat-tile">
                <div class="stat-tile__icon">
                  <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-heart-handshake-icon lucide-heart-handshake"><path d="M19.414 14.414C21 12.828 22 11.5 22 9.5a5.5 5.5 0 0 0-9.591-3.676.6.6 0 0 1-.818.001A5.5 5.5 0 0 0 2 9.5c0 2.3 1.5 4 3 5.5l5.535 5.362a2 2 0 0 0 2.879.052 2.12 2.12 0 0 0-.004-3 2.124 2.124 0 1 0 3-3 2.124 2.124 0 0 0 3.004 0 2 2 0 0 0 0-2.828l-1.881-1.882a2.41 2.41 0 0 0-3.409 0l-1.71 1.71a2 2 0 0 1-2.828 0 2 2 0 0 1 0-2.828l2.823-2.762"/></svg>
                </div>
                <div>
                  <div class="stat-tile__value" id="userContributions">0</div>
                  <div class="stat-tile__label" data-i18n="stats.contributions">Contributions</div>
                </div>
              </div>

              <div class="stat-tile">
                <div class="stat-tile__icon">
                  <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                </div>
                <div>
                  <div class="stat-tile__value" id="userListingsCount">0</div>
                  <div class="stat-tile__label" data-i18n="stats.myListings">My Ads</div>
                </div>
              </div>

              <div class="stat-tile">
                <div class="stat-tile__icon">
                  <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-calendar-heart-icon lucide-calendar-heart"><path d="M12.127 22H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5.125"/><path d="M14.62 18.8A2.25 2.25 0 1 1 18 15.836a2.25 2.25 0 1 1 3.38 2.966l-2.626 2.856a.998.998 0 0 1-1.507 0z"/><path d="M16 2v4"/><path d="M3 10h18"/><path d="M8 2v4"/></svg>
                </div>
                <div>
                  <div class="stat-tile__value" id="userJoinDate">—</div>
                  <div class="stat-tile__label" data-i18n="stats.memberSince">Member Since</div>
                </div>
              </div>
            </div>

            <div class="pf-settings">
              <div class="pf-settings__title" data-i18n="settings.title">Settings</div>
              <div class="pf-settings__list">

                <div class="pf-settings-row pf-settings-static" id="settingsNotificationsRow">
                  <div class="pf-settings-label">
                    <span data-i18n="settings.notifications">Notifications</span>
                  </div>
                  <div class="pf-settings-value">
                    <span class="pf-settings-badge" data-i18n="settings.soon">Soon</span>
                  </div>
                </div>

                <div class="pf-settings-row pf-settings-static" id="settingsSoundsRow">
                  <div class="pf-settings-label">
                    <span id="settingsSoundsLabel" data-i18n="settings.appSounds">App Sounds</span>
                  </div>
                  <div class="pf-settings-value">
                    <label class="pf-settings-toggle">
                      <input type="checkbox" id="settingsSoundsToggle" name="settingsSoundsToggle" role="switch" aria-labelledby="settingsSoundsLabel" />
                      <span class="pf-settings-toggle-slider"></span>
                    </label>
                  </div>
                </div>

                <div class="pf-settings-row pf-settings-danger" id="settingsLogoutRow"
                    data-i18n-confirm-title="confirmLogout.title"
                    data-confirm-title="Log Out"
                    data-i18n-confirm-message="confirmLogout.message"
                    data-confirm-message="Are you sure you want to log out of your account?"
                    data-i18n-confirm-action="confirmLogout.action"
                    data-confirm-action="Log Out">
                  <div class="pf-settings-label">
                    <span data-i18n="settings.logout">Log out</span>
                  </div>
                  <div class="pf-settings-value">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-left-icon lucide-chevron-left"><path d="m15 18-6-6 6-6"/></svg>
                  </div>
                </div>

                <div class="pf-settings-row pf-settings-danger" id="settingsDeleteAccountRow"
                    data-i18n-confirm-title="confirmDelete.title"
                    data-confirm-title="Delete Account"
                    data-i18n-confirm-message="confirmDelete.message"
                    data-confirm-message="Are you sure you want to delete your account? Your personal data will be erased and this cannot be undone. Prices, listings and places you published will stay."
                    data-i18n-confirm-action="confirmDelete.action"
                    data-confirm-action="Delete Account">
                  <div class="pf-settings-label">
                    <span data-i18n="settings.deleteAccount">Delete my account</span>
                  </div>
                  <div class="pf-settings-value">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-left-icon lucide-chevron-left"><path d="m15 18-6-6 6-6"/></svg>
                  </div>
                </div>

              </div>
            </div>

          </div>
        </div>
      </div>
    </div>

  </div>
</div>

<nav class="bottom-nav" aria-label="Mobile navigation">
  <a href="<?php echo e(route('gazamarket.home')); ?>" class="bottom-nav__link bottom-nav__link--home">
    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8.62 13.8A2.25 2.25 0 1 1 12 10.836a2.25 2.25 0 1 1 3.38 2.966l-2.626 2.856a.998.998 0 0 1-1.507 0z"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
    <span data-i18n="sidebar.home">Home</span>
  </a>
  <a href="<?php echo e(route('gazamarket.places')); ?>" class="bottom-nav__link bottom-nav__link--places" aria-disabled="true">
    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 21v-5a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v5"/><path d="M17.774 10.31a1.12 1.12 0 0 0-1.549 0 2.5 2.5 0 0 1-3.451 0 1.12 1.12 0 0 0-1.548 0 2.5 2.5 0 0 1-3.452 0 1.12 1.12 0 0 0-1.549 0 2.5 2.5 0 0 1-3.77-3.248l2.889-4.184A2 2 0 0 1 7 2h10a2 2 0 0 1 1.653.873l2.895 4.192a2.5 2.5 0 0 1-3.774 3.244"/><path d="M4 10.95V19a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8.05"/></svg>
    <span data-i18n="sidebar.places">Places</span>
  </a>

  <button type="button" class="bottom-nav__add" data-bs-toggle="modal" data-bs-target="#additionModal" aria-label="Add">
    <svg width="22" height="22" aria-hidden="true" focusable="false"><use href="#gm-i-plus"/></svg>
  </button>

  <a href="market.html" class="bottom-nav__link bottom-nav__link--market" aria-disabled="true">
    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
    <span data-i18n="sidebar.market">Market</span>
  </a>
  <a href="profile" class="bottom-nav__link bottom-nav__link--profile active" aria-current="page">
    <svg width="20" height="20" aria-hidden="true" focusable="false"><use href="#gm-i-user"/></svg>
    <span data-i18n="sidebar.profile">Profile</span>
  </a>
</nav>

<div class="modal-overlay" id="editModal" role="dialog" aria-modal="true" aria-labelledby="editModalTitle">
  <div class="modal-box">

    <div class="modal-header">
      <h2 class="modal-title" id="editModalTitle" data-i18n="editModal.title">Edit Profile</h2>
      <button class="modal-close" id="modalCloseBtn" type="button" aria-label="Close">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>
    </div>

    <div class="modal-body">

      <div class="modal-avatar-wrap" id="modalAvatarWrap">
        <div class="avatar" id="modalAvatar"></div>
        <div class="avatar-edit-btn">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13.997 4a2 2 0 0 1 1.76 1.05l.486.9A2 2 0 0 0 18.003 7H20a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h1.997a2 2 0 0 0 1.759-1.048l.489-.904A2 2 0 0 1 10.004 4z"/><circle cx="12" cy="13" r="3"/></svg>
        </div>
      </div>
      <input type="file" id="modalAvatarInput" accept="image/png, image/jpeg, image/webp" style="display:none;">
      <p class="upload-status" id="modalStatus" role="alert" aria-live="polite"></p>

      <div class="modal-form-group">
        <label class="modal-label" for="modalName" data-i18n="editModal.fullName">Full Name</label>
        <input class="modal-input" type="text" id="modalName" maxlength="45" autocomplete="name" data-i18n-placeholder="editModal.fullNamePlaceholder" placeholder="Enter your full name">
      </div>

      <div class="modal-form-group">
        <label class="modal-label" for="modalPhone" data-i18n="editModal.phone">Phone Number</label>
        <input class="modal-input" type="tel" id="modalPhone" dir="ltr" placeholder="05XX XXX XXX" data-i18n-placeholder="addListing.phonePlaceholder">
      </div>

      <div class="modal-form-group" id="phoneCodeGroup" style="display:none;">
        <label class="modal-label" for="modalPhoneCode" data-i18n="editModal.phoneCode">Verification code</label>
        <input class="modal-input" type="text" id="modalPhoneCode" inputmode="numeric" autocomplete="one-time-code" maxlength="6" dir="ltr" placeholder="------">
      </div>

      <div class="modal-form-group">
        <label class="modal-label" data-i18n="editModal.region">Region</label>
        <div class="region-picker" id="regionPicker">
          <input type="hidden" id="modalRegion" value="">

          <button type="button" class="region-current" id="regionCurrentBtn">
            <svg class="gm-region-pin" width="1em" height="1em" aria-hidden="true" focusable="false"><use href="#gm-i-map-pin"/></svg>
            <span id="regionCurrentText" class="placeholder" data-i18n="editModal.regionPlaceholder">Choose your region</span>
            <svg class="region-toggle-icon" width="1em" height="1em" aria-hidden="true" focusable="false"><use href="#gm-i-chevron-down"/></svg>
          </button>

          <div class="region-dropdown" id="regionDropdown"></div>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn-cancel" id="modalCancelBtn" type="button" data-i18n="editModal.cancel">Cancel</button>
      <button class="btn-save" id="modalSaveBtn" type="button" data-i18n="editModal.save">Save changes</button>
    </div>
  </div>
</div>

<div class="modal-overlay" id="confirmModal" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
  <div class="modal-box confirm-box">
    <div class="modal-header">
      <h2 class="modal-title" id="confirmTitle"></h2>
      <button class="modal-close" id="confirmCloseBtn" type="button" aria-label="Close">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>
    </div>

    <div class="modal-body">
      <p class="confirm-message" id="confirmMessage"></p>
    </div>

    <div class="modal-footer">
      <button class="btn-cancel" id="confirmCancelBtn" type="button" data-i18n="confirmModal.cancel">Cancel</button>
      <button class="btn-save btn-danger" id="confirmActionBtn" type="button"></button>
    </div>
  </div>
</div>
<?php $__env->stopSection(); ?>


<?php $__env->startSection('scripts'); ?>
<script src="<?php echo e(asset('gazamarket/js/profile.js')); ?>" defer></script>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('gazamarket.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views/gazamarket/profile.blade.php ENDPATH**/ ?>