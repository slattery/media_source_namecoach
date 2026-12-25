# Media Source NameCoach

## Introduction

This module finds people's name recordings at
[NameCoach](https://name-coach.com), and stores them as media items. It looks up
a person by email address, using the NameCoach API.

It provides:

- A media source and a media type, both called *NameCoach*. A media item stores
  the person's names, phonetic spelling, pronouns, notes, and the links and
  markup to play the recording. The audio file itself stays at NameCoach.
- A formatter, *Namecoach Display*, for fields that refer to these media items.
- A bulk action that finds the recordings of many profiles at once.


## Requirements

- Drupal 11.5 or later
- PHP 8.3 or later
- An API key from NameCoach
- [Automatic Entity Label](https://www.drupal.org/project/auto_entitylabel) 3.4
  or later, and [Token](https://www.drupal.org/project/token), which name the
  media items

The bulk action also needs
[Views Bulk Operations](https://www.drupal.org/project/views_bulk_operations).


## Installation

Install as you would normally install a contributed Drupal module. For further
information, see
[Installing Drupal Modules](https://www.drupal.org/docs/extending-drupal/installing-drupal-modules).


## Configuration

1. Go to Administration » Structure » Media types » NameCoach » Edit
   (`/admin/structure/media/manage/nc_remote`).
2. Enter your NameCoach API key, and save.

The API key is stored in the site's configuration, and is exported with it. To
keep it out of the export, set it in `settings.php` instead:

```php
$config['media_source_namecoach.settings']['nc_apikey'] = 'your-key';
```

### Adding a recording

Go to Content » Media » Add media » NameCoach, enter the person's email address
in the *NameCoach* field, and save. The other fields are filled in for you.

The media item is only saved if the person has a recording. If NameCoach can't
be reached, the form also says that there is no recording, and the log has the
details.

You can choose existing recordings in the media library, but not add new ones
there.

### Updating a recording

A media item keeps the values it was saved with. To fetch a value again, empty
its field and save the media item. If you change the email address, all values
are fetched again.

### Showing the recording

The module adds the storage for a field, `field_namecoach_mref`, to content. If
the site has the `yse_detail_profile` content type, the field is added to it
when the module is installed. You can add it to other content types yourself.

Choose the *Namecoach Display* formatter for the field, and one of these
formats:

- *Embedded JS Player Icon*
- *HTML iframe with Player Icon*
- *Link to participant NameCoach page*

The markup from NameCoach is shown without any filtering, because the player
needs its scripts. **Anyone who can edit NameCoach media items can change that
markup, and so add scripts to your pages.** Only give that permission to people
you trust.

### Finding the recordings of many profiles

Add a *Views bulk operations* field to a view of content, and select the action
*Fetch and associate a Namecoach record to entity*. In its settings, choose what
to do with profiles that already have a recording:

- *Skip existing records* leaves them as they are.
- *Update/replace existing records* adds a new media item. The old one is not
  deleted.

The action needs the fields `field_contact_email`, with the email address, and
`field_namecoach_mref` in the content type.

### Names of the media items

Media items are named after the person's last name and email address. To change
this, go to the *Automatic label* tab of the media type.


## Maintainers

- [slattery](https://github.com/slattery)
