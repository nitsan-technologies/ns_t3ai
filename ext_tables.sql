CREATE TABLE tx_nst3ai_domain_model_customlanguage (
	uid int(11) unsigned NOT NULL auto_increment,
	pid int(11) unsigned DEFAULT '0' NOT NULL,

	tstamp int(11) unsigned DEFAULT '0' NOT NULL,
	crdate int(11) unsigned DEFAULT '0' NOT NULL,
	deleted smallint(5) unsigned DEFAULT '0' NOT NULL,
	hidden smallint(5) unsigned DEFAULT '0' NOT NULL,
	starttime int(11) unsigned DEFAULT '0' NOT NULL,
	endtime int(11) unsigned DEFAULT '0' NOT NULL,

	sys_language_uid int(11) DEFAULT '0' NOT NULL,
	l10n_parent int(11) unsigned DEFAULT '0' NOT NULL,
	l10n_state text,
	l10n_diffsource mediumblob,

	t3ver_oid int(11) unsigned DEFAULT '0' NOT NULL,
	t3ver_wsid int(11) unsigned DEFAULT '0' NOT NULL,
	t3ver_state smallint(6) DEFAULT '0' NOT NULL,
	t3ver_stage int(11) DEFAULT '0' NOT NULL,

	iso_code varchar(255) NOT NULL DEFAULT '',
	speech varchar(255) NOT NULL DEFAULT '',

	PRIMARY KEY (uid),
	KEY parent (pid,deleted,hidden),
	KEY language_identifier (l10n_parent,sys_language_uid),
	KEY t3ver_oid (t3ver_oid,t3ver_wsid)
);
