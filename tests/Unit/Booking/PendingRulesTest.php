<?php

/*
 * Rules of RNF-11 that cannot be tested yet, because the code that applies them belongs to work
 * packages not delivered. They stay visible in every run of the suite.
 */

it('expires a request not answered within 48 hours, or at the check in (RN-11, package 1.5.8)')->todo();

it('expires an accepted booking not paid within 24 hours, or at the check in (RN-12, packages 1.5.4 and 1.5.8)')->todo();

it('starts and completes a stay at its dates (RN-17, package 1.5.8)')->todo();

it('releases the payment on the confirmed return, or after 72 hours (RN-18, packages 1.5.7 and 1.5.8)')->todo();
