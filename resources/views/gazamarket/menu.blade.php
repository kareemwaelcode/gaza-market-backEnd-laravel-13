@extends('gazamarket.master')

@section('title', 'Menu')

@section('styles')

@endsection


@section('content')

<div class="page-layout">
  <div class="place-page" id="placePage" aria-busy="true">

    <div class="place-skeleton" id="placeSkeleton" aria-hidden="true">
      <div class="place-skeleton__head"></div>
      <div class="place-skeleton__grid">
        <div></div><div></div><div></div>
      </div>
    </div>

    <header class="place-head" id="placeHead" hidden>
      <div class="place-head__main">
        <span class="place-avatar" id="placeAvatar"></span>
        <div class="place-head__text">
          <div class="place-head__top">
            <h1 class="place-name" id="placeName"></h1>
            <span class="place-status" id="placeStatus"><span class="place-status__dot"></span><span id="placeStatusText"></span></span>
          </div>
          <p class="place-where" id="placeWhere" hidden>
            <svg class="places-icon" width="14" height="14" aria-hidden="true" focusable="false"><use href="#gm-i-map-pin"/></svg>
            <span id="placeWhereText"></span>
          </p>
        </div>
      </div>
      <div class="place-actions">
        <a class="places-btn places-btn--wa" id="placeWa" href="#" target="_blank" rel="noopener noreferrer" hidden>
          <svg class="places-icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="#gm-i-whatsapp"/></svg>
          <span data-i18n="places.whatsapp">WhatsApp</span>
        </a>
        <a class="places-btn place-btn--call" id="placeCall" href="#" hidden>
          <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"/></svg>
          <span data-i18n="place.call">Call</span>
        </a>
        <a class="places-btn place-btn--call" id="placeMap" href="#" target="_blank" rel="noopener noreferrer" hidden>
          <svg class="places-icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="#gm-i-map-pin"/></svg>
          <span data-i18n="place.map">Map</span>
        </a>
      </div>
    </header>

    <div class="places-state" id="placeState" hidden>
      <span class="places-state__icon" aria-hidden="true">
        <svg class="places-icon" width="28" height="28" aria-hidden="true" focusable="false"><use href="#gm-i-circle-alert"/></svg>
      </span>
      <h2 class="places-state__title" id="placeStateTitle"></h2>
      <p class="places-state__sub" id="placeStateSub"></p>
      <button type="button" class="places-state__add" id="placeRetry" hidden data-i18n="place.retry">Try again</button>
      <a href="{{ route('gazamarket.places') }}" class="places-state__add" data-i18n="place.backToPlaces">Back to places</a>
    </div>

    <section class="place-menu" id="menu" aria-labelledby="placeMenuTitle" hidden>
      <h2 class="visually-hidden" id="placeMenuTitle" data-i18n="places.menu">Menu</h2>

      <div class="place-toolbar" id="placeToolbar" hidden>
        <div class="place-search" id="placeSearchWrap">
          <svg class="places-icon place-search__icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="#gm-i-search"/></svg>
          <input type="search" id="placeSearch" class="place-search__input" autocomplete="off" data-i18n-placeholder="place.searchMenu" placeholder="Search the menu..." aria-label="Search the menu" />
        </div>
        <button type="button" class="place-book-btn" id="placeBookBtn" data-bs-toggle="modal" data-bs-target="#bookingModal" hidden>
          <svg class="places-icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="#gm-i-calendar-check"/></svg>
          <span data-i18n="book.open">Book a table</span>
        </button>
      </div>

      <div class="place-menu__grid" id="placeMenuGrid"></div>

      <div class="places-state" id="placeMenuEmpty" hidden>
        <span class="places-state__icon" aria-hidden="true">
          <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg>
        </span>
        <h3 class="places-state__title" id="placeMenuEmptyTitle"></h3>
        <p class="places-state__sub" id="placeMenuEmptySub"></p>
      </div>

      <div class="ws__services place-services" id="placeServicesWrap" hidden>
        <h3 class="ws__sub" data-i18n="place.servicesTitle">Available services</h3>
        <div class="ws-services" id="placeServices"></div>
      </div>
    </section>

    <section class="ws" id="wsSection" aria-labelledby="wsTitle" hidden>
      <div class="ws__head">
        <h2 class="ws__title" id="wsTitle" data-i18n="ws.title">Workspace details</h2>
        <button type="button" class="ws__request" id="wsRequestBtn" data-bs-toggle="modal" data-bs-target="#wsSubModal" hidden>
          <span id="wsRequestIcon" aria-hidden="true"></span>
          <span data-i18n="ws.request">Request subscription</span>
        </button>
      </div>

      <div class="ws__card" id="wsRows"></div>

      <div class="ws__services" id="wsServicesWrap" hidden>
        <h3 class="ws__sub" data-i18n="ws.servicesTitle">Available services</h3>
        <div class="ws-services" id="wsServices"></div>
      </div>

            <div class="ws__services place-hours" id="placeHoursWrap" hidden>
        <h3 class="ws__sub" data-i18n="place.hoursTitle">Working hours</h3>
        <div class="place-hours__card" id="placeHours"></div>
        <button type="button" class="place-book-btn mt-3" id="placeAppointmentBtn" data-bs-toggle="modal" data-bs-target="#appointmentModal" hidden>
          <svg class="places-icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="#gm-i-calendar-check"/></svg>
          <span data-i18n="appt.open">Book an appointment</span>
        </button>
        <p class="place-book-note" id="placeAppointmentNote" role="status" hidden></p>
      </div>
    </section>

    <section class="place-ads" id="placeAdsSection" aria-labelledby="placeAdsTitle" hidden>
      <h2 class="ws__sub place-ads__title" id="placeAdsTitle" data-i18n="place.adsTitle">Announcements &amp; offers</h2>
      <div class="place-ads__grid" id="placeAds"></div>
    </section>

    <section class="place-discover" id="placeDiscover" aria-labelledby="placeDiscoverTitle">
      <h2 class="place-discover__title" id="placeDiscoverTitle" data-i18n="place.discover">Discover more on Gaza Market</h2>
      <div class="place-discover__grid">
        <a class="place-discover__card" href="{{ route('gazamarket.market') }}">
          <span class="place-discover__icon"><svg class="places-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#gm-i-shopping-bag"/></svg></span>
          <span class="place-discover__name" data-i18n="place.discoverMarket">Buy &amp; Sell Market</span>
          <span class="place-discover__sub" data-i18n="place.discoverMarketSub">Buy and sell from Gaza locals</span>
        </a>
        <a class="place-discover__card" href="{{ route('gazamarket.home') }}">
          <span class="place-discover__icon"><svg class="places-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#gm-i-tag"/></svg></span>
          <span class="place-discover__name" data-i18n="place.discoverPrices">Market prices</span>
          <span class="place-discover__sub" data-i18n="place.discoverPricesSub">Follow prices in real time</span>
        </a>
        <a class="place-discover__card" href="{{ route('gazamarket.places') }}">
          <span class="place-discover__icon"><svg class="places-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#gm-i-map-pin"/></svg></span>
          <span class="place-discover__name" data-i18n="place.discoverPlaces">More places</span>
          <span class="place-discover__sub" data-i18n="place.discoverPlacesSub">Discover restaurants and places in Gaza</span>
        </a>
      </div>
    </section>

  </div>
</div>

@php($mobileItems = array_values(array_filter($navItems, fn ($item) => $item['navigation_item_is_mobile'])))
@php($half = (int) ceil(count($mobileItems) / 2))
<nav class="bottom-nav" aria-label="Mobile navigation">
  @foreach (array_slice($mobileItems, 0, $half) as $item)
    <a href="{{ $item['navigation_item_url'] ?: '#' }}"
       @class(['bottom-nav__link', 'bottom-nav__link--'.$item['navigation_item_slug'], 'active' => $item['navigation_item_slug'] === 'places'])
       @if ($item['navigation_item_slug'] === 'places') aria-current="page" @endif>
      {{ \App\Support\NavigationMenu::icon($item['navigation_item_icon'], 20) }}
      <span data-name-ar="{{ $item['navigation_item_name_ar'] }}" data-name-en="{{ $item['navigation_item_name_en'] }}">{{ $item['navigation_item_name_ar'] }}</span>
      @if ($item['navigation_item_is_coming_soon'])
        <span class="bottom-nav__badge" data-i18n="sidebar.soon">قريباً</span>
      @endif
    </a>
  @endforeach

  <button type="button" class="bottom-nav__add" data-bs-toggle="modal" data-bs-target="#additionModal" aria-label="Add">
    <svg width="22" height="22" aria-hidden="true" focusable="false"><use href="#gm-i-plus"/></svg>
  </button>

  @foreach (array_slice($mobileItems, $half) as $item)
    <a href="{{ $item['navigation_item_url'] ?: '#' }}"
       @class(['bottom-nav__link', 'bottom-nav__link--'.$item['navigation_item_slug'], 'active' => $item['navigation_item_slug'] === 'places'])
       @if ($item['navigation_item_slug'] === 'places') aria-current="page" @endif>
      {{ \App\Support\NavigationMenu::icon($item['navigation_item_icon'], 20) }}
      <span data-name-ar="{{ $item['navigation_item_name_ar'] }}" data-name-en="{{ $item['navigation_item_name_en'] }}">{{ $item['navigation_item_name_ar'] }}</span>
      @if ($item['navigation_item_is_coming_soon'])
        <span class="bottom-nav__badge" data-i18n="sidebar.soon">قريباً</span>
      @endif
    </a>
  @endforeach
</nav>

<div class="modal fade booking-modal" id="bookingModal" tabindex="-1" aria-labelledby="bookingModalLabel" aria-hidden="true" role="dialog">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="booking-head">
        <div class="booking-head__text">
          <h5 class="booking-title" id="bookingModalLabel" data-i18n="book.title">Book your table</h5>
          <p class="booking-sub" data-i18n="book.sub">Send your request and the venue will confirm it with you on WhatsApp.</p>
        </div>
        <button type="button" class="addition-close-btn" data-bs-dismiss="modal" aria-label="Close dialog">
          <svg width="16" height="16" aria-hidden="true" focusable="false"><use href="#gm-i-x"/></svg>
        </button>
      </div>

      <div class="modal-body booking-body">
        <form class="booking-form" id="bookingForm" novalidate>
          <div class="booking-field">
            <label class="booking-label" for="bookName" data-i18n="book.name">Your name</label>
            <input class="booking-input" type="text" id="bookName" name="name" maxlength="80" autocomplete="name" data-i18n-placeholder="book.namePh" placeholder="Full name" aria-describedby="bookErrName" />
            <span class="booking-err" id="bookErrName" role="alert"></span>
          </div>

          <div class="booking-field">
            <label class="booking-label" for="bookPhone" data-i18n="book.whatsapp">WhatsApp number</label>
            <div class="booking-phone" dir="ltr">
              <button type="button" class="booking-code" id="bookCodeBtn" aria-label="Country code +970">
                <span id="bookCodeText" aria-live="polite">+970</span>
                <svg width="14" height="14" aria-hidden="true" focusable="false"><use href="#gm-i-arrow-left-right"/></svg>
              </button>
              <input type="hidden" id="bookCode" name="countryCode" value="970" />
              <input class="booking-input" type="tel" id="bookPhone" name="whatsapp" inputmode="tel" maxlength="15" autocomplete="tel-national" placeholder="0599123456" aria-describedby="bookErrPhone" />
            </div>
            <span class="booking-err" id="bookErrPhone" role="alert"></span>
          </div>

          <div class="booking-row">
            <div class="booking-field">
              <label class="booking-label" for="bookDate" data-i18n="book.date">Date</label>
              <input class="booking-input" type="date" id="bookDate" name="date" dir="ltr" aria-describedby="bookErrDate" />
              <span class="booking-err" id="bookErrDate" role="alert"></span>
            </div>
            <div class="booking-field">
              <label class="booking-label" id="bookTimeLabel" for="bookTimeBtn" data-i18n="book.time">Time</label>
              <div class="booking-select" id="bookTimeSelect">
                <button type="button" class="booking-select__trigger" id="bookTimeBtn" aria-haspopup="listbox" aria-expanded="false" aria-controls="bookTimeList" aria-describedby="bookErrTime">
                  <span class="booking-select__ph" data-i18n="book.timePh">Choose time</span>
                  <span class="booking-select__val" hidden></span>
                  <svg class="booking-select__chev" width="16" height="16" aria-hidden="true" focusable="false"><use href="#gm-i-chevron-down"/></svg>
                </button>
                <ul class="booking-select__panel" id="bookTimeList" role="listbox" aria-labelledby="bookTimeLabel" tabindex="-1"></ul>
                <select class="booking-native" id="bookTime" name="time" tabindex="-1" aria-hidden="true"></select>
              </div>
              <span class="booking-err" id="bookErrTime" role="alert"></span>
            </div>
          </div>

          <div class="booking-field">
            <label class="booking-label" for="bookPeople" data-i18n="book.people">Number of people</label>
            <input class="booking-input" type="text" inputmode="numeric" pattern="[0-9]*" id="bookPeople" name="peopleCount" maxlength="2" dir="ltr" autocomplete="off" data-i18n-placeholder="book.peoplePh" placeholder="1 - 10" aria-describedby="bookErrPeople" />
            <span class="booking-err" id="bookErrPeople" role="alert"></span>
          </div>

          <div class="booking-field">
            <label class="booking-label" id="bookTableLabel" for="bookTableBtn" data-i18n="book.table">Table</label>
            <div class="booking-select" id="bookTableSelect">
              <button type="button" class="booking-select__trigger" id="bookTableBtn" aria-haspopup="listbox" aria-expanded="false" aria-controls="bookTableList" aria-describedby="bookTableStatus bookErrTable" disabled>
                <span class="booking-select__ph" data-i18n="book.tablePh">Choose a table</span>
                <span class="booking-select__val" hidden></span>
                <svg class="booking-select__chev" width="16" height="16" aria-hidden="true" focusable="false"><use href="#gm-i-chevron-down"/></svg>
              </button>
              <ul class="booking-select__panel" id="bookTableList" role="listbox" aria-labelledby="bookTableLabel" tabindex="-1"></ul>
              <select class="booking-native" id="bookTable" name="tableId" tabindex="-1" aria-hidden="true" disabled></select>
            </div>
            <p class="booking-hint" id="bookTableStatus" hidden></p>
            <button type="button" class="booking-link" id="bookTablesRetry" data-i18n="book.retry" hidden>Try again</button>
            <span class="booking-err" id="bookErrTable" role="alert"></span>
          </div>

          <div class="booking-field">
            <label class="booking-label" for="bookNote">
              <span data-i18n="book.details">Other details</span>
              <span class="booking-opt" data-i18n="book.optional">(optional)</span>
            </label>
            <textarea class="booking-input booking-textarea" id="bookNote" name="note" rows="3" maxlength="300" data-i18n-placeholder="book.detailsPh" placeholder="Anything the venue should know"></textarea>
          </div>

          <p class="booking-form-err" id="bookFormErr" role="alert" hidden></p>

          <button type="submit" class="booking-submit" id="bookSubmit" disabled>
            <span id="bookSubmitLabel" data-i18n="book.submit">Send booking request</span>
          </button>
        </form>

        <div class="booking-done" id="bookingDone" tabindex="-1" hidden>
          <div class="price-success-icon mx-auto mb-3">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg>
          </div>
          <h5 class="fw-bold mb-2" data-i18n="book.doneTitle">Request sent</h5>
          <p class="text-muted mb-4 fs-15" data-i18n="book.doneDesc">Your request is pending. The venue will confirm it with you on WhatsApp.</p>
          <button type="button" class="booking-submit" data-bs-dismiss="modal" data-i18n="book.done">Done</button>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade booking-modal" id="appointmentModal" tabindex="-1" aria-labelledby="appointmentModalLabel" aria-hidden="true" role="dialog">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="booking-head">
        <div class="booking-head__text">
          <h5 class="booking-title" id="appointmentModalLabel" data-i18n="appt.title">Book an appointment</h5>
          <p class="booking-sub" data-i18n="appt.sub">Send your request and the clinic will confirm it with you on WhatsApp.</p>
        </div>
        <button type="button" class="addition-close-btn" data-bs-dismiss="modal" aria-label="Close dialog">
          <svg width="16" height="16" aria-hidden="true" focusable="false"><use href="#gm-i-x"/></svg>
        </button>
      </div>

      <div class="modal-body booking-body">
        <form class="booking-form" id="appointmentForm" novalidate>
          <div class="booking-field">
            <label class="booking-label" for="apptName" data-i18n="book.name">Your name</label>
            <input class="booking-input" type="text" id="apptName" name="name" maxlength="80" autocomplete="name" data-i18n-placeholder="book.namePh" placeholder="Full name" aria-describedby="apptErrName" />
            <span class="booking-err" id="apptErrName" role="alert"></span>
          </div>

          <div class="booking-field">
            <label class="booking-label" for="apptPhone" data-i18n="book.whatsapp">WhatsApp number</label>
            <div class="booking-phone" dir="ltr">
              <button type="button" class="booking-code" id="apptCodeBtn" aria-label="Country code +970">
                <span id="apptCodeText" aria-live="polite">+970</span>
                <svg width="14" height="14" aria-hidden="true" focusable="false"><use href="#gm-i-arrow-left-right"/></svg>
              </button>
              <input type="hidden" id="apptCode" name="countryCode" value="970" />
              <input class="booking-input" type="tel" id="apptPhone" name="whatsapp" inputmode="tel" maxlength="15" autocomplete="tel-national" placeholder="0599123456" aria-describedby="apptErrPhone" />
            </div>
            <span class="booking-err" id="apptErrPhone" role="alert"></span>
          </div>

          <div class="booking-row">
            <div class="booking-field">
              <label class="booking-label" for="apptDate" data-i18n="book.date">Date</label>
              <input class="booking-input" type="date" id="apptDate" name="date" dir="ltr" aria-describedby="apptErrDate" />
              <span class="booking-err" id="apptErrDate" role="alert"></span>
            </div>
            <div class="booking-field">
              <label class="booking-label" for="apptTime" data-i18n="book.time">Time</label>
              <select class="booking-input" id="apptTime" name="time" dir="ltr" disabled aria-describedby="apptTimeHint apptErrTime"></select>
              <span class="booking-err" id="apptErrTime" role="alert"></span>
            </div>
          </div>
          <p class="booking-hint" id="apptTimeHint" hidden></p>

          <div class="booking-field">
            <label class="booking-label" for="apptReason">
              <span data-i18n="appt.reason">Reason for the visit</span>
              <span class="booking-opt" data-i18n="book.optional">(optional)</span>
            </label>
            <input class="booking-input" type="text" id="apptReason" name="reason" maxlength="100" autocomplete="off" data-i18n-placeholder="appt.reasonPh" placeholder="e.g. check-up, follow-up" />
          </div>

          <div class="booking-field">
            <label class="booking-label" for="apptNote">
              <span data-i18n="book.details">Other details</span>
              <span class="booking-opt" data-i18n="book.optional">(optional)</span>
            </label>
            <textarea class="booking-input booking-textarea" id="apptNote" name="note" rows="3" maxlength="300" data-i18n-placeholder="appt.notePh" placeholder="Anything the clinic should know"></textarea>
          </div>

          <p class="booking-form-err" id="apptFormErr" role="alert" hidden></p>

          <button type="submit" class="booking-submit" id="apptSubmit">
            <span id="apptSubmitLabel" data-i18n="appt.submit">Send appointment request</span>
          </button>
        </form>

        <div class="booking-done" id="appointmentDone" tabindex="-1" hidden>
          <div class="price-success-icon mx-auto mb-3">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg>
          </div>
          <h5 class="fw-bold mb-2" data-i18n="appt.doneTitle">Request sent</h5>
          <p class="text-muted mb-4 fs-15" data-i18n="appt.doneDesc">Your request is pending. The clinic will confirm the appointment with you on WhatsApp.</p>
          <button type="button" class="booking-submit" data-bs-dismiss="modal" data-i18n="book.done">Done</button>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade booking-modal" id="wsSubModal" tabindex="-1" aria-labelledby="wsSubModalLabel" aria-hidden="true" role="dialog">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="booking-head">
        <div class="booking-head__text">
          <h5 class="booking-title" id="wsSubModalLabel" data-i18n="ws.subTitle">Request a subscription</h5>
          <p class="booking-sub" data-i18n="ws.subSub">Send your details and the space will contact you on WhatsApp.</p>
        </div>
        <button type="button" class="addition-close-btn" data-bs-dismiss="modal" aria-label="Close dialog">
          <svg width="16" height="16" aria-hidden="true" focusable="false"><use href="#gm-i-x"/></svg>
        </button>
      </div>

      <div class="modal-body booking-body">
        <form class="booking-form" id="wsSubForm" novalidate>
          <div class="booking-field">
            <label class="booking-label" for="wsName" data-i18n="ws.fullName">Full name</label>
            <input class="booking-input" type="text" id="wsName" name="name" maxlength="80" autocomplete="name" data-i18n-placeholder="ws.fullNamePh" placeholder="Your full name" aria-describedby="wsErrName" />
            <span class="booking-err" id="wsErrName" role="alert"></span>
          </div>

          <div class="booking-field">
            <label class="booking-label" for="wsPhone" data-i18n="book.whatsapp">WhatsApp number</label>
            <div class="booking-phone" dir="ltr">
              <button type="button" class="booking-code" id="wsCodeBtn" aria-label="Country code +970">
                <span id="wsCodeText" aria-live="polite">+970</span>
                <svg width="14" height="14" aria-hidden="true" focusable="false"><use href="#gm-i-arrow-left-right"/></svg>
              </button>
              <input type="hidden" id="wsCode" name="countryCode" value="970" />
              <input class="booking-input" type="tel" id="wsPhone" name="whatsapp" inputmode="tel" maxlength="15" autocomplete="tel-national" placeholder="0599123456" aria-describedby="wsErrPhone" />
            </div>
            <span class="booking-err" id="wsErrPhone" role="alert"></span>
          </div>

          <div class="booking-field">
            <span class="booking-label" id="wsDurationLabel" data-i18n="ws.type">Subscription type</span>
            <div class="ws-seg" id="wsDurationGroup" role="group" aria-labelledby="wsDurationLabel" aria-describedby="wsErrDuration">
              <button type="button" class="ws-seg__btn" data-value="day" aria-pressed="false" data-i18n="ws.daily">Daily</button>
              <button type="button" class="ws-seg__btn" data-value="week" aria-pressed="false" data-i18n="ws.weekly">Weekly</button>
              <button type="button" class="ws-seg__btn" data-value="month" aria-pressed="true" data-i18n="ws.monthly">Monthly</button>
            </div>
            <span class="booking-err" id="wsErrDuration" role="alert"></span>
          </div>

          <div class="booking-field">
            <label class="booking-label" for="wsDate" data-i18n="ws.startDate">Start date</label>
            <input class="booking-input" type="date" id="wsDate" name="startDate" dir="ltr" aria-describedby="wsErrDate" />
            <span class="booking-err" id="wsErrDate" role="alert"></span>
          </div>

          <div class="booking-field">
            <label class="booking-label" for="wsNote">
              <span data-i18n="ws.note">Notes</span>
              <span class="booking-opt" data-i18n="book.optional">(optional)</span>
            </label>
            <textarea class="booking-input booking-textarea" id="wsNote" name="note" rows="3" maxlength="300" data-i18n-placeholder="ws.notePh" placeholder="Anything the space should know"></textarea>
          </div>

          <p class="booking-form-err" id="wsFormErr" role="alert" hidden></p>

          <button type="submit" class="booking-submit" id="wsSubmit">
            <span id="wsSubmitLabel" data-i18n="ws.submit">Send request</span>
          </button>
        </form>

        <div class="booking-done" id="wsSubDone" tabindex="-1" hidden>
          <div class="price-success-icon mx-auto mb-3">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg>
          </div>
          <h5 class="fw-bold mb-2" data-i18n="ws.doneTitle">Request sent</h5>
          <p class="text-muted mb-4 fs-15" data-i18n="ws.doneDesc">The space will review your request and contact you on WhatsApp.</p>
          <button type="button" class="booking-submit" data-bs-dismiss="modal" data-i18n="book.done">Done</button>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection


@section('scripts')
<script src="{{ asset('gazaMarket/js/gm-config.js') }}" defer></script>
<script src="{{ asset('gazaMarket/js/places-api.js') }}" defer></script>
<script src="{{ asset('gazaMarket/js/booking.js') }}" defer></script>
<script src="{{ asset('gazaMarket/js/workspace.js') }}" defer></script>
<script src="{{ asset('gazaMarket/js/appointment-booking.js') }}" defer></script>
<script src="{{ asset('gazaMarket/js/menu.js') }}" defer></script>
@endsection