# -*- coding: utf-8 -*-
from .object import Object
from .service import Service
from .model import Model
import io


class DoroJark(Object, Service, Model):
    def __init__(self, DeviceId=None, AppVersionString="3.1.7", region="tw"):
        self.region = region
        Service.__init__(self)
        Model.__init__(self)
        if DeviceId is not None:
            self.InitService(DeviceId, AppVersionString)
