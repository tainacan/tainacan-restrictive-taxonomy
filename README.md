# Tainacan Restrictive Taxonomy

A Tainacan plugin that allows defining a Taxonomy as a restrictive. When defined as so and the user is of a role that should be restricted by this taxonomy, you can bind the user to one or more terms of that Taxonomy. Then this user will only be able to edit items that contain that specific term in that taxonomy.

## Build it!

Make the script executable:

```sh
chmod u+x build.sh
```

```sh
./build.sh
```

To, besides that, move the necessary plugin files to your WordPress plugin directory:

```sh
./build.sh /var/www/html/wp-content/plugins/
```

## How to use it?

Just move all files to a folder inside WordPress plugins folder (`wp-content/plugins`) (which is what the script does);

Download and activate Tainacan Restrictive Taxonomy. And Tainacan, of course;
