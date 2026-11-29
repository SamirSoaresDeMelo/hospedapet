<?php

/*
 * Rules of RNF-11 that cannot be tested yet, because the code that applies them belongs to work
 * packages not delivered. They stay visible in every run of the suite.
 */

it('releases the payment on the confirmed return, or after 72 hours (RN-18, packages 1.5.7 and 1.5.8)')->todo();
